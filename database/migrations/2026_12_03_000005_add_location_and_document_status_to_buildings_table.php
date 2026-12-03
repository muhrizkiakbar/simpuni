<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('buildings', function (Blueprint $table) {
            $table->string('sisi_bangunan')->nullable();
            $table->string('ruas_jalan')->nullable();
            $table->boolean('status_imb')->nullable();
            $table->boolean('status_pbg')->nullable();
            $table->boolean('status_slf')->nullable();
            $table->boolean('status_dok')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('buildings', function (Blueprint $table) {
            $table->dropColumn([
                'sisi_bangunan',
                'ruas_jalan',
                'status_imb',
                'status_pbg',
                'status_slf',
                'status_dok',
            ]);
        });
    }
};
