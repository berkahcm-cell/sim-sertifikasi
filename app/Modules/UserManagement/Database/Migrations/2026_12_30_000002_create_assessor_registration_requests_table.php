<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessor_registration_requests', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('name', 255);
            $table->string('title', 100)->nullable();
            $table->string('national_id', 32);
            $table->string('competency_field', 200)->nullable();
            $table->string('certificate_number', 100)->nullable();
            $table->string('email', 150);
            $table->string('phone', 30);
            $table->text('address');
            $table->string('password');
            $table->timestamp('terms_accepted_at');
            $table->string('status', 30)->default('pending_verification');
            $table->timestamp('verification_sent_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('verification_method', 30)->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->foreignId('rejected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('rejection_reason')->nullable();
            $table->unsignedInteger('resend_count')->default(0);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assessor_id')->nullable()->constrained('assessors')->nullOnDelete();
            $table->string('ip_hash', 64)->nullable();
            $table->string('user_agent_hash', 64)->nullable();
            $table->timestamps();

            $table->index(['email', 'status']);
            $table->index(['national_id', 'status']);
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessor_registration_requests');
    }
};
