<?php

namespace App\Services;

use App\Exceptions\DenunciationException;
use App\Http\Requests\Admin\Denunciations\InputRequest;
use App\Http\Requests\Admin\Denunciations\WarningLetterRequest;
use App\Jobs\SendNotificationAdminNewDenunciation;
use App\Models\Attachment;
use Illuminate\Support\Facades\Storage;
use App\Models\Duty;
use Illuminate\Http\Request;
use App\Repositories\Denunciations;
use App\Services\ApplicationService;
use App\Models\Denunciation;
use App\Models\DenunciationAppeal;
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
        'building:id,name',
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
        $params = $this->isAdmin() ? $request->all() : $request->except('sanggah_status');
        $denunciations = $this->denunciationRepository->filter($params, $this->reportRelations());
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
            abort_if($current->appeal()->exists(), 409, 'Laporan dengan pengajuan sanggah harus disimpan.');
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

    public function warning_letter(Denunciation $denunciation, WarningLetterRequest $request): array
    {
        $letter = null;
        if (! $request->filled('state') && $request->hasFile('surat_tugas')
            && ! in_array($denunciation->state, ['sent', 'done', 'reject'], true)) {
            $letter = $request->file('surat_tugas')->store('duties/surat_tugas', 'public');
            if ($letter === false) {
                throw new \RuntimeException('Surat tugas gagal disimpan.');
            }
        }

        try {
            [$report, $duty] = DB::transaction(function () use ($denunciation, $request, $letter) {
                $current = $this->reportQuery()->lockForUpdate()->findOrFail($denunciation->id);
                abort_if($current->state !== $denunciation->state, 409, 'Status laporan sudah berubah.');
                if (in_array($current->state, ['done', 'reject'], true)) {
                    return [$current, null];
                }
                abort_if(
                    $current->appeal()->where('status', DenunciationAppeal::PENDING)->exists(),
                    409,
                    'Putuskan sanggah sebelum melanjutkan proses laporan.',
                );

                if ($request->filled('state')) {
                    if ($request->state === 'done' && $current->state !== 'sent') {
                        $this->completeReport($current);
                    } elseif ($request->state === 'reject' && $current->state === 'sent') {
                        $current->catatan_reject = $request->validated('catatan_reject') ?? $current->catatan_reject;
                        $this->transition($current, 'reject');
                        $this->notifyReporterAfterCommit($current, 'Pelaporan Ditolak', 'ditolak', 'denunciation_reject');
                    }

                    return [$current, null];
                }

                $nextState = $this->evolve_state($current->state);
                if ($nextState === null) {
                    return [$current, null];
                }
                if ($nextState === 'diterima') {
                    $this->transition($current, $nextState);

                    return [$current, null];
                }

                $assignment = $request->validate(['user_petugas_id' => ['required', 'integer', 'exists:users,id']]);
                if ($nextState === 'teguran_lisan') {
                    $current->issueAppealCode();
                }
                $this->transition($current, $nextState);

                return [$current, $this->create_duty($current, $assignment['user_petugas_id'], $letter)];
            }, 3);
        } catch (Throwable $exception) {
            $this->cleanupFiles([$letter]);
            throw $exception;
        }
        if ($duty === null) {
            $this->cleanupFiles([$letter]);
        }

        return [$report, $duty];
    }

    // Workflow actions call this inside a transaction after locking the report.
    public function completeReport(Denunciation $report): void
    {
        if ($report->state === 'done') {
            return;
        }
        $this->transition($report, 'done');
        $report->duties()->whereIn('state', ['waiting', 'on_going'])->update(['state' => 'canceled']);
        $this->notifyReporterAfterCommit($report, 'Pelaporan Selesai', 'selesai', 'denunciation_done');
    }

    private function transition(Denunciation $report, string $state): void
    {
        $previousState = $report->state;
        $report->state = $state;
        $report->save();
        $this->create_log_denunciation($report, $previousState);
    }

    public function show(string $id)
    {
        return $this->reportQuery()->findOrFail($id)->load(array_merge($this->reportRelations(), [
            'log_denunciations', 'duties.user_petugas', 'duties.user_admin', 'duties.attachments',
        ]));
    }

    public function findBySlug(string $slug, bool $withDetails = true): Denunciation
    {
        try {
            $id = decrypt($slug);
        } catch (DecryptException $exception) {
            abort(404);
        }
        if (! is_int($id) && ! (is_string($id) && ctype_digit($id))) {
            abort(404);
        }

        return $withDetails ? $this->show((string) $id) : $this->reportQuery()->findOrFail($id);
    }

    private function isAdmin(): bool
    {
        return in_array($this->currentUser->type_user, User::ADMIN_ROLES, true);
    }

    private function reportRelations(): array
    {
        return $this->isAdmin()
            ? [...self::REPORT_RELATIONS, 'appeal:id,denunciation_id,status']
            : self::REPORT_RELATIONS;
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

    protected function create_duty(Denunciation $denunciation, int $officerId, ?string $letter): Duty
    {
        $duty = $denunciation->duties()->create([
            'user_petugas_id' => $officerId,
            'user_admin_id' => $this->currentUser->id,
            'state_type' => $denunciation->state,
            'surat_tugas' => $letter,
        ]);
        $this->notifyAfterCommit(function () use ($denunciation, $duty) {
            $warningType = str_replace('_', ' ', strtoupper($duty->state_type));
            $this->send_notification(
                $denunciation,
                $duty->user_petugas,
                'Tugas Baru',
                "Ada tugas baru dengan jenis peringatan {$warningType}. Harap segera periksa detailnya.",
                'assignment_new',
            );
        });

        return $duty;
    }

    private function notifyReporterAfterCommit(Denunciation $report, string $title, string $result, string $topic): void
    {
        $this->notifyAfterCommit(function () use ($report, $title, $result, $topic) {
            $name = $report->type_denunciation?->name;
            $this->send_notification($report, $report->user_pelapor, $title,
                "Pelaporan dengan jenis laporan {$name} telah {$result}.", $topic);
        });
    }

    private function notifyAfterCommit(callable $send): void
    {
        DB::afterCommit(function () use ($send) {
            try {
                $send();
            } catch (Throwable) {
                Log::warning('Notifikasi perubahan laporan gagal dikirim.');
            }
        });
    }

    public function send_notification($data, $user, $title, $description, $topic)
    {
        $project_id = 'simpuni-banjarbaru';
        $fcm = $user?->fcm_token;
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
