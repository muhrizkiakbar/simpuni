<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('address_clasifications', function (Blueprint $table) {
            $table->string('warna')->nullable();
            $table->string('ruas_ref')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('address_clasifications', function (Blueprint $table) {
            $table->dropColumn(['warna', 'ruas_ref']);
        });
    }
};