<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('denunciations', function (Blueprint $table) {
            $table->string('rt')->nullable();
            $table->string('rw')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('denunciations', function (Blueprint $table) {
            $table->dropColumn(['rt', 'rw']);
        });
    }
};
