<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('address_clasifications', function (Blueprint $table) {
            $table->unsignedInteger('ruas_no')->nullable();
            $table->string('ruas_id')->nullable();
            $table->string('ruas_nama')->nullable();
            $table->string('ruas_area')->nullable();
            $table->json('ruas_geometri')->nullable();
            $table->dropColumn('ruas_ref');
        });
    }

    public function down(): void
    {
        Schema::table('address_clasifications', function (Blueprint $table) {
            $table->string('ruas_ref')->nullable();
            $table->dropColumn(['ruas_no', 'ruas_id', 'ruas_nama', 'ruas_area', 'ruas_geometri']);
        });
    }
};