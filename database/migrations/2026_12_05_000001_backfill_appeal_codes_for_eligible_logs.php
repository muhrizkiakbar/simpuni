<?php

use App\Models\Denunciation;
use App\Models\DenunciationAppeal;
use App\Models\LogDenunciation;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $states = DenunciationAppeal::SUBMISSION_STATES;
        $eligibleReports = static fn ($query) => $query->whereIn('state', $states);

        // Never replace an existing half-written code; its intended value cannot
        // be recovered safely from only the encrypted value or the hash.
        $hasPartialCode = LogDenunciation::query()
            ->whereIn('new_state', $states)
            ->whereHas('denunciation', $eligibleReports)
            ->where(function ($query) {
                $query->where(function ($query) {
                    $query->whereNull('appeal_code_hash')->whereNotNull('appeal_code');
                })->orWhere(function ($query) {
                    $query->whereNotNull('appeal_code_hash')->whereNull('appeal_code');
                });
            })
            ->exists();

        if ($hasPartialCode) {
            throw new RuntimeException('Backfill kode sanggah dihentikan: ditemukan kode historis yang hanya memiliki nilai terenkripsi atau hash. Periksa data sebelum melanjutkan.');
        }

        $logs = LogDenunciation::query()
            ->whereIn('new_state', $states)
            ->whereNull('appeal_code_hash')
            ->whereNull('appeal_code')
            ->whereHas('denunciation', $eligibleReports)
            ->select(['id', 'denunciation_id'])
            ->orderBy('id')
            ->lazyById();

        foreach ($logs as $log) {
            DB::transaction(function () use ($log, $states) {
                $report = Denunciation::query()->lockForUpdate()->find($log->denunciation_id);
                if ($report === null || ! in_array($report->state, $states, true)) {
                    return;
                }

                $current = $report->log_denunciations()
                    ->whereNull('appeal_code_hash')
                    ->whereNull('appeal_code')
                    ->lockForUpdate()
                    ->find($log->id);

                if ($current === null || ! in_array($current->new_state, $states, true)) {
                    return;
                }

                $current->issueAppealCode();
                LogDenunciation::withoutTimestamps(fn () => $current->save());
            }, 3);
        }
    }

    public function down(): void
    {
        // Keep issued codes: they may already be printed or given to residents.
        // Re-running up() is safe because it only processes logs without a code.
    }
};
