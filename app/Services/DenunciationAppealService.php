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

    private function ensureCanSubmit(?LogDenunciation $log, ?Denunciation $report, string $hash): void
    {
        if ($log === null || $report === null || $log->appeal_code_hash !== $hash) {
            $this->submissionError(404, 'Kode sanggah tidak ditemukan.');
        }

        if ($log->appeal()->exists()) {
            $this->submissionError(409, 'Kode ini sudah digunakan untuk pengajuan sanggah.');
        }

        if (! in_array($report->state, DenunciationAppeal::SUBMISSION_STATES, true)) {
            $this->submissionError(409, 'Pengajuan sanggah untuk laporan ini sudah ditutup.');
        }
    }

    private function submissionError(int $status, string $message): never
    {
        throw new HttpResponseException(response()->json(['message' => $message], $status, ['Cache-Control' => 'no-store']));
    }
}