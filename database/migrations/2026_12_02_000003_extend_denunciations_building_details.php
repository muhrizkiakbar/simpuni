<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('denunciations', function (Blueprint $table) {
            $table->foreignId('address_clasification_id')->nullable()->constrained('address_clasifications')->restrictOnDelete();
            $table->foreignId('building_clasification_id')->nullable()->constrained('building_clasifications')->restrictOnDelete();
            $table->foreignId('subfunction_building_id')->nullable()->constrained('subfunction_buildings')->restrictOnDelete();

            foreach ([
                'ruas_jalan', 'sisi_bangunan', 'nomor_bangunan', 'nama_bangunan', 'tipe_bangunan',
                'kategori_pemilik', 'tingkat_permanensi', 'jenis_permohonan', 'nomor_registrasi',
                'nomor_dokumen_izin', 'status_nomor_slf', 'kategori_konsultan',
            ] as $column) {
                $table->string($column)->nullable();
            }
            foreach (['jumlah_massa_bangunan', 'jumlah_lantai_basement', 'jumlah_unit', 'kapasitas_penghuni'] as $column) {
                $table->unsignedInteger($column)->nullable();
            }
            $table->decimal('luas_bangunan', 14, 2)->nullable();
            $table->decimal('tinggi_bangunan', 10, 2)->nullable();
            $table->decimal('luas_basement', 14, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('denunciations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('address_clasification_id');
            $table->dropConstrainedForeignId('building_clasification_id');
            $table->dropConstrainedForeignId('subfunction_building_id');
            $table->dropColumn([
                'ruas_jalan', 'sisi_bangunan', 'nomor_bangunan', 'nama_bangunan', 'tipe_bangunan',
                'kategori_pemilik', 'tingkat_permanensi', 'jenis_permohonan', 'nomor_registrasi',
                'nomor_dokumen_izin', 'status_nomor_slf', 'kategori_konsultan', 'jumlah_massa_bangunan',
                'jumlah_lantai_basement', 'jumlah_unit', 'kapasitas_penghuni', 'luas_bangunan',
                'tinggi_bangunan', 'luas_basement',
            ]);
        });
    }
};
