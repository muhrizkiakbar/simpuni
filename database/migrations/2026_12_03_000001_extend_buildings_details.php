<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('buildings', function (Blueprint $table) {
            // Nullable at the database layer keeps existing rows migratable.
            // BuildingRequest requires this relation for new and updated payloads.
            $table->foreignId('address_clasification_id')
                ->nullable()
                ->constrained('address_clasifications')
                ->restrictOnDelete();
            $table->foreignId('subfunction_building_id')
                ->nullable()
                ->constrained('subfunction_buildings')
                ->restrictOnDelete();

            foreach ([
                'klasifikasi_bangunan',
                'klasifikasi_tingkat_risiko',
                'kelas_bgn',
                'tipe_bangunan',
                'kategori_pemilik',
                'pemilik_bangunan',
                'material_utama',
                'warna_bangunan',
                'jenis_permohonan',
                'nomor_registrasi',
                'status_nomor_slf',
                'tipe_konsultasi',
            ] as $column) {
                $table->string($column)->nullable();
            }

            $table->text('keterangan_pengguna')->nullable();
            $table->text('catatan_tambahan')->nullable();

            foreach ([
                'jumlah_massa_bangunan',
                'jumlah_lantai_basement',
                'jumlah_unit',
                'kapasitas_penghuni',
                'tingkat_permanensi',
            ] as $column) {
                $table->unsignedInteger($column)->nullable();
            }

            $table->decimal('luas_basement', 14, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('buildings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('address_clasification_id');
            $table->dropConstrainedForeignId('subfunction_building_id');
            $table->dropColumn([
                'klasifikasi_bangunan',
                'klasifikasi_tingkat_risiko',
                'kelas_bgn',
                'tipe_bangunan',
                'kategori_pemilik',
                'pemilik_bangunan',
                'material_utama',
                'warna_bangunan',
                'jenis_permohonan',
                'nomor_registrasi',
                'status_nomor_slf',
                'tipe_konsultasi',
                'keterangan_pengguna',
                'catatan_tambahan',
                'jumlah_massa_bangunan',
                'jumlah_lantai_basement',
                'jumlah_unit',
                'kapasitas_penghuni',
                'tingkat_permanensi',
                'luas_basement',
            ]);
        });
    }
};
