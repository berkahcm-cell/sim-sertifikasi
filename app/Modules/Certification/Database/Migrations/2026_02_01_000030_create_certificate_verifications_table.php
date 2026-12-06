<?php

use App\Enums\CertificateStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificate_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('certificate_id')->constrained('certificates')->restrictOnDelete();
            $table->string('verification_code', 100)->nullable();
            $table->string('result', 30)->default(CertificateStatus::Active->value);
            // Only hashed visitor metadata is stored; no personal data is retained.
            $table->string('ip_hash', 64)->nullable();
            $table->string('user_agent_hash', 64)->nullable();
            $table->timestamp('verified_at');
            $table->timestamps();

            $table->index('certificate_id');
            $table->index('result');
            $table->index('verified_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificate_verifications');
    }
};
