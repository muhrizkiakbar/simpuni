<?php

use App\Models\Denunciation;
use App\Models\DenunciationAppeal;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

Schedule::command('app:send-notification-require-action-denunciation-command')->dailyAt('08:00');

Artisan::command('denunciations:issue-appeal-codes', function () {
    $eligibleReports = fn () => Denunciation::whereIn('state', DenunciationAppeal::SUBMISSION_STATES)
        ->whereNull('appeal_code_hash');

    $issued = 0;
    foreach ($eligibleReports()->select('id')->lazyById() as $report) {
        $issued += (int) DB::transaction(function () use ($eligibleReports, $report) {
            $current = $eligibleReports()->lockForUpdate()->find($report->id);
            if ($current === null) {
                return false;
            }

            $current->issueAppealCode();

            return Denunciation::withoutTimestamps(fn () => $current->save());
        }, 3);
    }

    $this->info("Kode sanggah diterbitkan untuk {$issued} laporan.");
})->purpose('Terbitkan kode sanggah untuk laporan lama yang masih memenuhi syarat');
