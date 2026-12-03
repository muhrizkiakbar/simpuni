<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('building_imb', function (Blueprint $table) {
            $table->id();
            $table->foreignId('building_id')->constrained('buildings')->restrictOnDelete();
            $table->string('nomor_rekomendasi_imb_terbaru');
            $table->string('nomor_rekomendasi_lama_lainnya');
            $table->string('tanggal');
            $table->string('nama');
            $table->string('lokasi_bangunan');
            $table->string('luas');
            $table->string('penggunaan_jumlah');
            $table->string('retribusi');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('building_imb');
    }
};
