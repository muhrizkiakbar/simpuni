<?php

namespace App\Services;

use App\Models\Denunciation;
use App\Models\DenunciationAppeal;
use App\Models\User;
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
            $report = Denunciation::where('appeal_code_hash', $hash)->first();
            $this->ensureCanSubmit($report, $hash);

            $disk = Storage::disk('appeals');
            $documents = [];
            foreach ($files as $file) {
                $storageName = Str::uuid().'.pdf';
                $paths[] = $storageName;
                if (! $disk->putFileAs('', $file, $storageName)) {
                    throw new RuntimeException('Dokumen sanggah gagal disimpan.');
                }

                $originalName = preg_replace('/\p{C}+/u', '', mb_scrub($file->getClientOriginalName(), 'UTF-8'));
                $documents[] = [
                    'file_path' => $storageName,
                    'file_name' => mb_substr(trim($originalName ?? ''), 0, 255, 'UTF-8') ?: 'dokumen-sanggah.pdf',
                    'size' => $file->getSize(),
                ];
            }

            DB::transaction(function () use ($report, $hash, $description, $documents, &$databaseWritesFinished) {
                $databaseWritesFinished = false;
                $current = Denunciation::lockForUpdate()->find($report->id);
                $this->ensureCanSubmit($current, $hash);
                try {
                    $appeal = $current->appeal()->create([
                        'state_at_submission' => $current->state,
                        'keterangan' => $description,
                        'status' => DenunciationAppeal::PENDING,
                    ]);
                } catch (UniqueConstraintViolationException) {
                    $this->submissionError(409, 'Laporan ini sudah memiliki pengajuan sanggah.');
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
            $this->submissionError(500, 'Sanggah belum dapat dikonfirmasi. Silakan coba lagi nanti.');
        }
    }

    public function review(Denunciation $report, User $reviewer, string $decision, ?string $note): DenunciationAppeal
    {
        return DB::transaction(function () use ($report, $reviewer, $decision, $note) {
            $current = Denunciation::lockForUpdate()->findOrFail($report->id);
            $appeal = $current->appeal()->firstOrFail();
            abort_if($appeal->status !== DenunciationAppeal::PENDING, 409, 'Sanggah sudah diputuskan.');

            $appeal->status = $decision;
            $appeal->catatan_admin = $note;
            $appeal->reviewed_by_user_id = $reviewer->id;
            $appeal->reviewed_at = now();
            $appeal->save();

            if ($decision === DenunciationAppeal::ACCEPTED) {
                (new DenunciationService($reviewer))->completeReport($current);
            }

            return $appeal->setRelation('denunciation', $current);
        }, 3);
    }

    private function ensureCanSubmit(?Denunciation $report, string $hash): void
    {
        if ($report === null || $report->appeal_code_hash !== $hash) {
            $this->submissionError(404, 'Kode sanggah tidak ditemukan.');
        }

        if ($report->appeal()->exists()) {
            $this->submissionError(409, 'Laporan ini sudah memiliki pengajuan sanggah.');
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