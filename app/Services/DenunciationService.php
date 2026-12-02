<?php

namespace App\Services;

use App\Exceptions\DenunciationException;
use App\Http\Requests\Admin\Denunciations\InputRequest;
use App\Jobs\SendNotificationAdminNewDenunciation;
use App\Models\Attachment;
use Illuminate\Support\Facades\Storage;
use App\Models\Duty;
use Illuminate\Http\Request;
use App\Repositories\Denunciations;
use App\Services\ApplicationService;
use App\Models\Denunciation;
use App\Models\LogDenunciation;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\ValidationException;
use Throwable;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;

class DenunciationService extends ApplicationService
{
    private const REPORT_RELATIONS = [
        'attachments', 'function_building', 'type_denunciation', 'user_pelapor',
        'address_clasification', 'building_clasification', 'subfunction_building',
    ];

    protected $denunciationRepository;
    protected $currentUser;

    public function __construct(User $user)
    {
        $this->currentUser = $user;
        $this->denunciationRepository = new Denunciations();
    }

    public function denunciations(Request $request)
    {
        $denunciations = $this->denunciationRepository->filter($request->all(), self::REPORT_RELATIONS);
        if ($this->currentUser->type_user === 'pelapor') {
            $denunciations->where('user_pelapor_id', $this->currentUser->id);
        }
        return $denunciations;
    }

    public function create(InputRequest $request)
    {
        $stored = [];
        try {
            $denunciation = DB::transaction(function () use ($request, &$stored) {
                $denunciation = new Denunciation($this->inputAttributes($request));
                $denunciation->user_pelapor_id = $this->currentUser->id;
                $denunciation->state = 'sent';
                $denunciation->save();
                $this->storePhotos($denunciation, $request->file('attachments') ?? [], $stored);

                return $denunciation;
            });
        } catch (Throwable $exception) {
            $this->cleanupFiles($stored);
            throw $exception;
        }
        // Dispatch only after the report and its attachments commit successfully.
        SendNotificationAdminNewDenunciation::dispatch($denunciation->id);

        return $denunciation->load(self::REPORT_RELATIONS);
    }

    public function update(Denunciation $denunciation, InputRequest $request)
    {
        $stored = [];
        $removed = [];
        try {
            $denunciation = DB::transaction(function () use ($denunciation, $request, &$stored, &$removed) {
                $current = $this->reportQuery()->whereKey($denunciation->id)->lockForUpdate()->firstOrFail();
                if ($request->isCancellation()) {
                    if ($current->state !== 'sent') {
                        throw new HttpResponseException(response()->json(['error' => 'Tidak bisa membatalkan laporan.'], 400));
                    }
                    $current->state = 'cancel';
                    $current->save();

                    return $current;
                }
                $deleteIds = $request->validated('delete_attachment_ids') ?? [];
                $deletions = $current->attachments()->whereIn('id', $deleteIds)->get();
                if ($deletions->count() !== count($deleteIds)) {
                    throw ValidationException::withMessages(['delete_attachment_ids' => 'Foto tidak ditemukan pada laporan ini.']);
                }
                $files = $request->file('attachments') ?? [];
                if ($current->attachments()->count() - $deletions->count() + count($files) > 4) {
                    throw ValidationException::withMessages(['attachments' => 'Maksimal 4 foto tersimpan per laporan.']);
                }
                $current->fill($this->inputAttributes($request));
                $current->save();
                $removed = $deletions->pluck('file_path')->all();
                $current->attachments()->whereIn('id', $deletions->modelKeys())->delete();
                $this->storePhotos($current, $files, $stored);

                return $current;
            });
        } catch (Throwable $exception) {
            $this->cleanupFiles($stored);
            throw $exception;
        }
        $this->cleanupFiles($removed);

        return $denunciation->load(self::REPORT_RELATIONS);
    }

    public function delete(Denunciation $denunciation)
    {
        $paths = [];
        DB::transaction(function () use ($denunciation, &$paths) {
            $current = $this->reportQuery()->whereKey($denunciation->id)->lockForUpdate()->firstOrFail();
            $duties = $current->duties()->get(['id', 'foto', 'surat_tugas']);
            $attachments = Attachment::where('attachable_type', Duty::class)->whereIn('attachable_id', $duties->modelKeys());
            $paths = array_merge(
                $current->attachments()->pluck('file_path')->all(),
                $attachments->pluck('file_path')->all(),
                $duties->pluck('foto')->all(),
                $duties->pluck('surat_tugas')->all(),
            );
            $attachments->delete();
            $current->attachments()->delete();
            $current->duties()->delete();
            $current->log_denunciations()->delete();
            $current->delete();
        });
        $this->cleanupFiles($paths);

        return $denunciation;
    }

    private function inputAttributes(InputRequest $request): array
    {
        return array_diff_key($request->validated(), array_flip(['attachments', 'delete_attachment_ids']));
    }

    private function storePhotos(Denunciation $denunciation, array $files, array &$stored): void
    {
        foreach ($files as $file) {
            $path = $file->store('denunciations', 'public');
            if (! is_string($path) || $path === '') {
                throw new \RuntimeException('Foto gagal disimpan.');
            }
            $stored[] = $path;
            $denunciation->attachments()->create([
                'file_name' => $file->getClientOriginalName(), 'file_path' => $path,
                'mime_type' => $file->getMimeType(), 'size' => $file->getSize(),
            ]);
        }
    }

    private function cleanupFiles(array $paths): void
    {
        $paths = array_values(array_filter(array_unique($paths)));
        if ($paths === []) {
            return;
        }
        try {
            if (! Storage::disk('public')->delete($paths)) {
                Log::warning('Pembersihan file pelaporan belum tuntas.', ['file_count' => count($paths)]);
            }
        } catch (Throwable $exception) {
            Log::warning('Pembersihan file pelaporan gagal.', ['file_count' => count($paths)]);
        }
    }

    public function warning_letter(Denunciation $denunciation, $request)
    {
        if ($denunciation->state == "done" || $denunciation->state == 'reject') {
            return [$denunciation, null];
        }

        $currentState = $denunciation->state;

        if (!empty($request->state)) {
            if ($request->state == 'done' && $denunciation->state != 'sent') {
                $denunciation->state = 'done';
                $denunciation->save();

                $title = "Pelaporan Selesai";
                $description = "Pelaporan dengan jenis laporan ". $denunciation->type_denunciation->name." telah selesai.";
                $this->send_notification($denunciation, $denunciation->user_pelapor, $title, $description, "denunciation_done");

                $log_denunciation = $this->create_log_denunciation($denunciation, $currentState);

                Duty::whereIn('state', ['waiting', 'on_going'])->update(['state' => 'canceled']);

                return [$denunciation, null];
            } elseif ($request->state == 'reject' && $denunciation->state == 'sent') {
                if (!empty($request->catatan_reject)) {
                    $denunciation->catatan_reject = $request->catatan_reject;
                }
                $denunciation->state = 'reject';
                $denunciation->save();

                $title = "Pelaporan Ditolak";
                $description = "Pelaporan dengan jenis laporan ". $denunciation->type_denunciation->name." telah ditolak.";
                $this->send_notification($denunciation, $denunciation->user_pelapor, $title, $description, "denunciation_reject");


                $log_denunciation = $this->create_log_denunciation($denunciation, $currentState);

                return [$denunciation, null];
            } else {
                return [$denunciation, null];
            }
        }

        $denunciation->state = $this->evolve_state($denunciation->state);
        $denunciation->save();

        $log_denunciation = $this->create_log_denunciation($denunciation, $currentState);

        if ($denunciation->state == 'diterima') {
            return [$denunciation, null];
        }

        $duty = $this->create_duty($denunciation, $request);

        return [$denunciation, $duty];
    }

    public function show(string $id)
    {
        return $this->reportQuery()->findOrFail($id)->load(array_merge(self::REPORT_RELATIONS, [
            'log_denunciations', 'duties.user_petugas', 'duties.user_admin', 'duties.attachments',
        ]));
    }

    public function findBySlug(string $slug): Denunciation
    {
        try {
            $id = decrypt($slug);
        } catch (DecryptException $exception) {
            abort(404);
        }
        if (! is_int($id) && ! (is_string($id) && ctype_digit($id))) {
            abort(404);
        }

        return $this->show((string) $id);
    }

    private function reportQuery()
    {
        $query = Denunciation::query();
        if ($this->currentUser->type_user === 'pelapor') {
            $query->where('user_pelapor_id', $this->currentUser->id);
        }

        return $query;
    }

    //API count pelaporan baru dan count pelaporan dalam proses (gabung)
    public function count_by_new_and_in_progress(Request $request)
    {
        $results = Denunciation::select(
            DB::raw("SUM(CASE WHEN state IN ('diterima', 'teguran_lisan', 'sp1','sp2', 'sp3', 'sk_bongkar') THEN 1 ELSE 0 END) as in_progress"),
            DB::raw("SUM(CASE WHEN state = 'sent' THEN 1 ELSE 0 END) as sent"),
        )
        ->get();

        return $results;
    }

    //API count index pelaporan per bulan berdasarkan status terakhir
    public function count_every_state_by_month_year(Request $request)
    {
        $results = Denunciation::select(
            DB::raw("SUM(CASE WHEN state = 'sent' THEN 1 ELSE 0 END) as sent"),
            DB::raw("SUM(CASE WHEN state = 'reject' THEN 1 ELSE 0 END) as reject"),
            DB::raw("SUM(CASE WHEN state = 'diterima' THEN 1 ELSE 0 END) as diterima"),
            DB::raw("SUM(CASE WHEN state = 'teguran_lisan' THEN 1 ELSE 0 END) as teguran_lisan"),
            DB::raw("SUM(CASE WHEN state = 'sp1' THEN 1 ELSE 0 END) as sp1"),
            DB::raw("SUM(CASE WHEN state = 'sp2' THEN 1 ELSE 0 END) as sp2"),
            DB::raw("SUM(CASE WHEN state = 'sp3' THEN 1 ELSE 0 END) as sp3"),
            DB::raw("SUM(CASE WHEN state = 'sk_bongkar' THEN 1 ELSE 0 END) as sk_bongkar"),
            DB::raw("SUM(CASE WHEN state = 'done' THEN 1 ELSE 0 END) as done"),
        )
        ->whereMonth('created_at', $request->month)
        ->whereYear('created_at', $request->year)
        ->get();

        return $results;
    }

    //API count statistik pelaporan pertahun setiap bulan
    public function count_done_by_year(Request $request)
    {

        $results = Denunciation::select(
            DB::raw("DATE_FORMAT(created_at, '%m') as month"),
            DB::raw("SUM(CASE WHEN state = 'done' THEN 1 ELSE 0 END) as done"),
        )
        ->whereYear('created_at', $request->year)
        ->groupBy('month')
        ->orderBy('month')
        ->get();

        return $results;
    }

    public function count_denunciation_in_progress(Request $request)
    {
        $results = Denunciation::select(
            DB::raw('COUNT(*) AS total_rows'),
            DB::raw("SUM(CASE WHEN state IN ('diterima', 'teguran_lisan', 'sp1','sp2', 'sp3', 'sk_bongkar') THEN 1 ELSE 0 END) as in_progress"),
        )
            ->where('user_pelapor_id', $request->user_pelapor_id)
            ->get();

        return $results;
    }

    protected function evolve_state($state)
    {
        if ($state == 'sent') {
            return 'diterima';
        } elseif ($state == 'diterima') {
            return 'teguran_lisan';
        } elseif ($state == 'teguran_lisan') {
            return 'sp1';
        } elseif ($state == 'sp1') {
            return 'sp2';
        } elseif ($state == 'sp2') {
            return 'sp3';
        } elseif ($state == 'sp3') {
            return 'sk_bongkar';
        } elseif ($state == 'sk_bongkar') {
            return 'done';
        } elseif ($state == 'done') {
            return 'done';
        }
    }

    protected function create_log_denunciation($denunciation, $currentState)
    {
        $log_denunciation = new LogDenunciation();
        $log_denunciation->denunciation_id = $denunciation->id;
        $log_denunciation->user_admin_id = $this->currentUser->id;
        $log_denunciation->current_state = $currentState;
        $log_denunciation->new_state = $denunciation->state;
        $log_denunciation->save();

        return $log_denunciation;
    }

    protected function create_duty($denunciation, $request)
    {
        $duty = new Duty();
        $duty->denunciation_id = $denunciation->id;
        $duty->user_petugas_id = $request->user_petugas_id;
        $duty->user_admin_id = $this->currentUser->id;
        $duty->state_type = $denunciation->state;

        if (!empty($request->surat_tugas) && $request->hasFile('surat_tugas')) {
            if (!is_null($duty->surat_tugas)) {
                Storage::delete($duty->surat_tugas);
            }

            $file = $request->file('surat_tugas');
            $filePath = $file->store('duties/surat_tugas', 'public');

            $duty->surat_tugas = $filePath;
            $duty->save();
        }

        $duty_service = new DutyService(new User());
        $title = "Tugas Baru";
        $description = "Ada tugas baru dengan jenis peringatan ". str_replace('_', ' ', strtoupper($duty->state_type)).". Harap segera periksa detailnya.";
        $this->send_notification($denunciation, $duty->user_petugas, $title, $description, "assignment_new");


        $duty->save();

        return $duty;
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
                "title" => $title,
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
