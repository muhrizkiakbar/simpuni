<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('denunciations', function (Blueprint $table) {
            $table->text('appeal_code')->nullable();
            $table->char('appeal_code_hash', 64)->nullable()->unique();
        });

        Schema::create('denunciation_appeals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('denunciation_id')->unique()->constrained()->restrictOnDelete();
            $table->string('state_at_submission');
            $table->text('keterangan');
            $table->string('status')->default('pending');
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('catatan_admin')->nullable();
            $table->timestamps();
        });

        Schema::create('denunciation_appeal_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('denunciation_appeal_id')->constrained()->restrictOnDelete();
            $table->string('file_name');
            $table->string('file_path');
            $table->unsignedInteger('size');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('denunciation_appeal_documents');
        Schema::dropIfExists('denunciation_appeals');

        Schema::table('denunciations', function (Blueprint $table) {
            $table->dropUnique(['appeal_code_hash']);
            $table->dropColumn(['appeal_code', 'appeal_code_hash']);
        });
    }
};