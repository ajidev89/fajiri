<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * KYC (Veriff identity verification) has been removed from the platform.
 * This drops its tables and the data in them; rolling back recreates them empty.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('documents');
        Schema::dropIfExists('verification_sessions');
        Schema::dropIfExists('kycs');
    }

    public function down(): void
    {
        Schema::create('kycs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->enum('provider', ['veriff'])->default('veriff');
            $table->foreignUuid('verification_session_id')->nullable();
            $table->enum('status', ['not_started', 'pending', 'approved', 'resubmission', 'declined'])->default('not_started');
            $table->dateTimeTz('verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('verification_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->enum('provider', ['veriff'])->default('veriff');
            $table->string('session_id')->nullable();
            $table->enum('status', ['created', 'in_progress', 'completed', 'failed'])->default('created');
            $table->timestamps();
        });

        Schema::create('documents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->enum('provider', ['veriff'])->default('veriff');
            $table->foreignUuid('verification_session_id')->nullable();
            $table->enum('type', ['document-front', 'document-back', 'face']);
            $table->string('url');
            $table->string('name');
            $table->string('mimetype');
            $table->timestamps();
        });
    }
};
