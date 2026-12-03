<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('buildings', function (Blueprint $table) {
            $table->renameColumn('nomor_izin_bangunan', 'nomor_dokumen_bangunan');
        });
    }

    public function down(): void
    {
        Schema::table('buildings', function (Blueprint $table) {
            $table->renameColumn('nomor_dokumen_bangunan', 'nomor_izin_bangunan');
        });
    }
};
