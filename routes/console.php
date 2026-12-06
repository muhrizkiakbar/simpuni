<?php

use App\Models\Denunciation;
use App\Models\DenunciationAppeal;
use App\Models\LogDenunciation;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

Schedule::command('app:send-notification-require-action-denunciation-command')->dailyAt('08:00');

// Sapu file sanggah yatim (mis. proses berhenti setelah file ditulis tetapi
// sebelum metadata commit) supaya disk privat tidak menumpuk.
Schedule::command('sanggah:prune-orphan-documents')->dailyAt('02:30');

Artisan::command('denunciations:issue-appeal-codes', function () {
    $eligibleLogs = LogDenunciation::whereIn('new_state', DenunciationAppeal::SUBMISSION_STATES)
        ->whereNull('appeal_code_hash')
        ->whereHas('denunciation', fn ($report) => $report->whereIn('state', DenunciationAppeal::SUBMISSION_STATES));

    $issued = 0;
    foreach ($eligibleLogs->select('id', 'denunciation_id')->lazyById() as $log) {
        $issued += (int) DB::transaction(function () use ($log) {
            $report = Denunciation::lockForUpdate()->find($log->denunciation_id);
            $current = $report?->log_denunciations()->whereNull('appeal_code_hash')->lockForUpdate()->find($log->id);
            if ($current === null || ! in_array($report->state, DenunciationAppeal::SUBMISSION_STATES, true)) {
                return false;
            }

            $current->issueAppealCode();

            return LogDenunciation::withoutTimestamps(fn () => $current->save());
        }, 3);
    }

    $this->info("Kode sanggah diterbitkan untuk {$issued} log laporan.");
})->purpose('Terbitkan kode sanggah untuk log lama pada laporan yang masih memenuhi syarat');
