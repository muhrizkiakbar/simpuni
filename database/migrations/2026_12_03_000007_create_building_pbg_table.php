<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('building_pbg', function (Blueprint $table) {
            $table->id();
            $table->foreignId('building_id')->constrained('buildings')->restrictOnDelete();
            $table->string('nomor_rekomendasi_pbg');
            $table->string('tanggal');
            $table->string('nama_pemilik');
            $table->string('nama_bangunan');
            $table->text('alamat');
            $table->string('fungsi');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('building_pbg');
    }
};
