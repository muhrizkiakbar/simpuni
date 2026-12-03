<?php

namespace App\Services;

use App\Http\Requests\Admin\Duties\SubmitRequest;
use App\Models\Denunciation;
use App\Models\DenunciationAppeal;
use App\Models\Duty;
use Illuminate\Http\Request;
use App\Repositories\Duties;
use App\Services\ApplicationService;
use App\Models\User;
use Exception;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class DutyService extends ApplicationService
{
    protected $dutyRepository;
    protected $currentUser;

    public function __construct(User $user)
    {
        $this->currentUser = $user;
        $this->dutyRepository = new Duties();
    }

    public function duties(Request $request)
    {
        $duties = $this->dutyRepository->filter($request->all(), ["user_petugas", "denunciation", "user_admin"]);
        return $duties;
    }

    public function create($request)
    {
    }

    public function update(Duty $duty, $request)
    {
    }

    // mulai pengantaran
    public function start(Request $request, Duty $duty)
    {
        return DB::transaction(function () use ($request, $duty) {
            $report = Denunciation::lockForUpdate()->findOrFail($duty->denunciation_id);
            $current = Duty::lockForUpdate()->findOrFail($duty->id);
            $this->ensureDutyIsActionable($current, $report);
            abort_unless((int) $current->denunciation_id === (int) $report->id, 409, 'Relasi laporan tugas sudah berubah. Muat ulang tugas.');
            $current->start_latitude = $request->start_latitude;
            $current->start_longitude = $request->start_longitude;
            $current->state = 'on_going';
            $current->save();

            return $current;
        }, 3);
    }

    // selesai pengantaran
    public function submit(Duty $duty, SubmitRequest $request)
    {
        $this->ensureDutyIsActionable($duty);
        $data = $request->validated();
        $buildingSubmission = new DutyBuildingSubmissionService();
        $paths = [];
        $attachments = [];
        $commitMayHaveBeenAttempted = false;
        try {
            foreach (array_filter($request->file('attachments') ?? []) as $file) {
                $path = $file->store('duties', 'public');
                if ($path === false) {
                    throw new RuntimeException('Lampiran tugas gagal disimpan.');
                }
                $paths[] = $path;
                $attachments[] = [
                    'file_name' => $file->getClientOriginalName(),
                    'file_path' => $path,
                    'mime_type' => $file->getMimeType(),
                    'size' => $file->getSize(),
                ];
            }

            return DB::transaction(function () use ($duty, $data, $attachments, $buildingSubmission, &$commitMayHaveBeenAttempted) {
                $report = Denunciation::lockForUpdate()->findOrFail($duty->denunciation_id);
                $current = Duty::lockForUpdate()->findOrFail($duty->id);
                $this->ensureDutyIsActionable($current, $report);
                abort_unless((int) $current->denunciation_id === (int) $report->id, 409, 'Relasi laporan tugas sudah berubah. Muat ulang tugas.');
                $buildingSubmission->lockBuilding($report);
                $current->setRelation('denunciation', $report);

                if (SubmitRequest::hasBuildingChanges($data)) {
                    $buildingSubmission->apply($current, $data, (int) $this->currentUser->id);
                }

                $current->fill(array_intersect_key($data, array_flip([
                    'submit_longitude', 'submit_latitude', 'catatan', 'nomor_izin_bangunan',
                ])));
                $current->state = 'done';
                $current->tanggal_pengantaran = now();
                $current->save();
                $current->attachments()->createMany($attachments);
                $report->touch();
                $buildingSubmission->lockBuilding($report);
                $current->setRelation('building_submission_snapshot', $buildingSubmission->snapshot($current));

                // Keep this set across retries because a failed commit may have succeeded.
                $commitMayHaveBeenAttempted = true;

                return $current;
            }, 3);
        } catch (Throwable $exception) {
            if ($paths !== []) {
                if ($commitMayHaveBeenAttempted) {
                    Log::warning('Lampiran tugas dipertahankan karena hasil commit belum dapat dipastikan.', ['file_count' => count($paths)]);
                } else {
                    try {
                        if (! Storage::disk('public')->delete($paths)) {
                            Log::warning('Pembersihan lampiran tugas gagal.', ['file_count' => count($paths)]);
                        }
                    } catch (Throwable) {
                        Log::warning('Pembersihan lampiran tugas gagal.', ['file_count' => count($paths)]);
                    }
                }
            }

            throw $exception;
        }
    }

    private function ensureDutyIsActionable(Duty $duty, ?Denunciation $report = null): void
    {
        abort_unless((int) $duty->user_petugas_id === (int) $this->currentUser->id, 403);
        abort_unless(in_array($duty->state, ['waiting', 'on_going'], true), 409, 'Tugas sudah selesai atau dibatalkan.');
        if ($report?->state === 'done') {
            abort_if($report->appeal()->where('status', DenunciationAppeal::ACCEPTED)->exists(), 409, 'Laporan sudah selesai melalui sanggah.');
        }
    }

    public function show(string $id)
    {
        return Duty::find($id);
    }

    public function showForOfficer(string $id): Duty
    {
        $duty = Duty::where('user_petugas_id', $this->currentUser->id)->findOrFail($id);

        return DB::transaction(function () use ($duty) {
            $report = Denunciation::lockForUpdate()->findOrFail($duty->denunciation_id);
            $current = Duty::where('user_petugas_id', $this->currentUser->id)
                ->lockForUpdate()->findOrFail($duty->id);
            abort_unless((int) $current->denunciation_id === (int) $report->id, 409, 'Relasi laporan tugas sudah berubah. Muat ulang tugas.');
            $buildingSubmission = new DutyBuildingSubmissionService();
            $buildingSubmission->lockBuilding($report);
            $current->setRelation('denunciation', $report);
            $current->setRelation('building_submission_snapshot', $buildingSubmission->snapshot($current));

            return $current;
        }, 3);
    }

    public function delete(string $id)
    {

    }

    public function send_notification($data, $user, $title, $description, $topic)
    {
        $project_id = 'simpuni-banjarbaru';
        $fcm = $user->fcm_token;
        if ($fcm == null) {
            return;
        }

        $firebase = (new Factory())->withServiceAccount(storage_path('app/json/account_google.json'));

        $messaging = $firebase->createMessaging();

        $message = CloudMessage::new()
        ->toToken($fcm);

        $message = CloudMessage::fromArray([
            'token' => $fcm,
            'notification' => [
                "body" => $description,
                "title" => $title
            ], // optional
            'data' => [
                'user_id' => $user->id,
                'slug' => encrypt($data->id),
                'notification_type' => $topic
            ], // optional
        ]);

        try {
            $result = $messaging->send($message);
        } catch (\Throwable $e) {
            return 'Error: ' . $e->getMessage();
        }

    }
}
