<?php

namespace App\Services;

use App\Models\Denunciation;
use App\Models\DenunciationAppeal;
use App\Models\DenunciationAppealDocument;
use App\Models\LogDenunciation;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class DenunciationAppealService
{

    public function submit(string $code, string $description, array $files): void
    {
        $paths = [];
        $databaseWritesFinished = false;
        try {
            $hash = hash('sha256', strtolower($code));
            $log = LogDenunciation::where('appeal_code_hash', $hash)->first();
            $this->ensureCanSubmit($log, $log?->denunciation, $hash);

            $disk = Storage::disk('appeals');
            $documents = [];
            foreach ($files as $file) {
                $extension = DenunciationAppealDocument::MIME_EXTENSIONS[$file->getMimeType()]
                    ?? throw new RuntimeException('Format dokumen sanggah tidak didukung.');
                $storageName = Str::uuid().'.'.$extension;
                $paths[] = $storageName;
                if (! $disk->putFileAs('', $file, $storageName)) {
                    throw new RuntimeException('Dokumen sanggah gagal disimpan.');
                }

                $originalName = preg_replace('/\p{C}+/u', '', mb_scrub($file->getClientOriginalName(), 'UTF-8'));
                $documents[] = [
                    'file_path' => $storageName,
                    'file_name' => mb_substr(trim($originalName ?? ''), 0, 255, 'UTF-8') ?: 'dokumen-sanggah.'.$extension,
                    'size' => $file->getSize(),
                ];
            }

            DB::transaction(function () use ($log, $hash, $description, $documents, &$databaseWritesFinished) {
                $databaseWritesFinished = false;
                $report = Denunciation::lockForUpdate()->find($log->denunciation_id);
                $current = $report?->log_denunciations()->lockForUpdate()->find($log->id);
                $this->ensureCanSubmit($current, $report, $hash);
                try {
                    $appeal = $current->appeal()->create([
                        'state_at_submission' => $report->state,
                        'keterangan' => $description,
                    ]);
                } catch (UniqueConstraintViolationException) {
                    $this->submissionError(409, 'Kode ini sudah digunakan untuk pengajuan sanggah.');
                }
                $appeal->documents()->createMany($documents);
                $databaseWritesFinished = true;
            }, 3);
        } catch (Throwable $exception) {
            // A failed commit response can leave completed writes in the database.
            if ($paths !== [] && ! $databaseWritesFinished) {
                try {
                    $disk->delete($paths);
                } catch (Throwable) {
                    Log::warning('Pembersihan dokumen sanggah gagal.', ['file_count' => count($paths)]);
                }
            }

            if ($exception instanceof HttpResponseException) {
                throw $exception;
            }

            Log::error('Pengiriman sanggah gagal.', [
                'exception_type' => $exception::class,
                'commit_unknown' => $databaseWritesFinished,
            ]);
            $this->submissionError(500, 'Pengiriman sanggah belum dapat dipastikan. Silakan coba lagi nanti.');
        }
    }

    /**
     * Read-only history for a single QR code. Limited to the log that owns the
     * code: no other log, report identity, or private attachment is exposed.
     */
    public function history(string $code): array
    {
        $hash = hash('sha256', strtolower($code));
        $log = LogDenunciation::where('appeal_code_hash', $hash)->first();
        $report = $log?->denunciation;

        if ($log === null || $report === null || $log->appeal_code_hash !== $hash) {
            $this->submissionError(404, 'Kode sanggah tidak ditemukan.');
        }

        $appeal = $log->appeal()->first();
        [$canSubmit, $reason] = $this->submissionEligibility($log, $report, $appeal !== null);

        return [
            'log_state' => $log->new_state,
            'denunciation_state' => $report->state,
            'can_submit' => $canSubmit,
            'reason' => $reason,
            'appeal' => $appeal === null ? null : [
                'keterangan' => $appeal->keterangan,
                'state_at_submission' => $appeal->state_at_submission,
                'created_at' => $appeal->created_at,
            ],
        ];
    }

    private function ensureCanSubmit(?LogDenunciation $log, ?Denunciation $report, string $hash): void
    {
        if ($log === null || $report === null || $log->appeal_code_hash !== $hash) {
            $this->submissionError(404, 'Kode sanggah tidak ditemukan.');
        }

        [$canSubmit, $reason] = $this->submissionEligibility($log, $report, $log->appeal()->exists());
        if ($canSubmit) {
            return;
        }

        [$status, $message] = match ($reason) {
            'already_submitted' => [409, 'Kode ini sudah digunakan untuk pengajuan sanggah.'],
            'report_closed' => [409, 'Pengajuan sanggah untuk laporan ini sudah ditutup.'],
            default => [409, 'Kode sanggah bukan dari tahap laporan yang sedang aktif.'],
        };
        $this->submissionError($status, $message);
    }

    /**
     * A code may only be submitted while it belongs to the newest transition of
     * the report and that transition produced the report's current state.
     *
     * @return array{0: bool, 1: string|null}
     */
    private function submissionEligibility(LogDenunciation $log, Denunciation $report, bool $alreadySubmitted): array
    {
        if ($alreadySubmitted) {
            return [false, 'already_submitted'];
        }

        if (! in_array($report->state, DenunciationAppeal::SUBMISSION_STATES, true)) {
            return [false, 'report_closed'];
        }

        if ($log->new_state !== $report->state || ! $this->isLatestTransitionLog($log, $report)) {
            return [false, 'stage_changed'];
        }

        return [true, null];
    }

    private function isLatestTransitionLog(LogDenunciation $log, Denunciation $report): bool
    {
        return (int) $report->log_denunciations()->orderByDesc('id')->value('id') === (int) $log->id;
    }

    private function submissionError(int $status, string $message): never
    {
        throw new HttpResponseException(response()->json(['message' => $message], $status, ['Cache-Control' => 'no-store']));
    }
}