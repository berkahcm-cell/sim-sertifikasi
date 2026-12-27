<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applicant_registration_requests', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('name', 150);
            $table->string('nik', 16);
            $table->string('birth_place', 100);
            $table->date('birth_date');
            $table->char('gender', 1);
            $table->string('email', 150);
            $table->string('phone', 30);
            $table->text('address');
            $table->string('password');
            $table->timestamp('terms_accepted_at');
            $table->string('status', 30)->default('pending_verification');
            $table->timestamp('verification_sent_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('applicant_id')->nullable()->constrained('applicants')->nullOnDelete();
            $table->string('ip_hash', 64)->nullable();
            $table->string('user_agent_hash', 64)->nullable();
            $table->timestamps();

            $table->index(['email', 'status']);
            $table->index(['nik', 'status']);
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applicant_registration_requests');
    }
};
