<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('denunciations', function (Blueprint $table) {
            $table->renameColumn('kategori_konsultan', 'tipe_konsultasi');
        });
    }

    public function down(): void
    {
        Schema::table('denunciations', function (Blueprint $table) {
            $table->renameColumn('tipe_konsultasi', 'kategori_konsultan');
        });
    }
};
