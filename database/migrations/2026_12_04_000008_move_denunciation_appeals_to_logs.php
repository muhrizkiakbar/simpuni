<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        $legacyReports = DB::table('denunciations')->where(function ($query) {
            $query->whereNotNull('appeal_code')->orWhereNotNull('appeal_code_hash')
                ->orWhereExists(function ($appeals) {
                    $appeals->selectRaw('1')->from('denunciation_appeals')
                        ->whereColumn('denunciation_appeals.denunciation_id', 'denunciations.id');
                });
        });

        $states = ['teguran_lisan', 'sp1', 'sp2', 'sp3'];
        $unmapped = (clone $legacyReports)->whereNotExists(function ($logs) use ($states) {
            $logs->selectRaw('1')->from('log_denunciations')
                ->whereColumn('log_denunciations.denunciation_id', 'denunciations.id')
                ->whereIn('new_state', $states);
        })->count();
        if ($unmapped > 0) {
            throw new RuntimeException("{$unmapped} laporan lama memiliki kode atau sanggah tanpa log teguran/SP. Lengkapi pemetaan sebelum migrasi.");
        }

        Schema::table('log_denunciations', function (Blueprint $table) {
            $table->text('appeal_code')->nullable();
            $table->char('appeal_code_hash', 64)->nullable()->unique();
        });
        Schema::table('denunciation_appeals', function (Blueprint $table) {
            $table->foreignId('log_denunciation_id')->nullable()->unique()
                ->constrained('log_denunciations')->restrictOnDelete();
        });

        DB::transaction(function () use ($legacyReports, $states) {
            foreach ($legacyReports->select('id', 'appeal_code', 'appeal_code_hash')->lazyById() as $report) {
                $logId = DB::table('log_denunciations')->where('denunciation_id', $report->id)
                    ->whereIn('new_state', $states)
                    ->orderByRaw("CASE WHEN new_state = 'teguran_lisan' THEN 0 ELSE 1 END")
                    ->orderBy('id')->value('id');

                if ($logId === null) {
                    throw new RuntimeException('Log tujuan sanggah berubah saat migrasi.');
                }

                DB::table('log_denunciations')->where('id', $logId)->update([
                    'appeal_code' => $report->appeal_code,
                    'appeal_code_hash' => $report->appeal_code_hash,
                ]);
                DB::table('denunciation_appeals')->where('denunciation_id', $report->id)
                    ->update(['log_denunciation_id' => $logId]);
            }
        });

        Schema::table('denunciation_appeals', function (Blueprint $table) {
            $table->dropColumn('status');
            $table->unsignedBigInteger('denunciation_id')->nullable()->change();
            $table->unsignedBigInteger('log_denunciation_id')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        if (DB::table('denunciation_appeals')->whereNull('denunciation_id')->exists()
            || DB::table('log_denunciations')->whereNotNull('appeal_code_hash')->whereNotExists(function ($reports) {
                $reports->selectRaw('1')->from('denunciations')
                    ->whereColumn('denunciations.id', 'log_denunciations.denunciation_id')
                    ->whereColumn('denunciations.appeal_code_hash', 'log_denunciations.appeal_code_hash');
            })->exists()) {
            throw new RuntimeException('Rollback akan menghilangkan data sanggah atau kode per log yang sudah diterbitkan.');
        }

        Schema::table('denunciation_appeals', function (Blueprint $table) {
            $table->string('status')->default('pending');
            $table->unsignedBigInteger('denunciation_id')->nullable(false)->change();
            $table->dropForeign(['log_denunciation_id']);
            $table->dropUnique(['log_denunciation_id']);
            $table->dropColumn('log_denunciation_id');
        });
        Schema::table('log_denunciations', function (Blueprint $table) {
            $table->dropUnique(['appeal_code_hash']);
            $table->dropColumn(['appeal_code', 'appeal_code_hash']);
        });
    }
};
