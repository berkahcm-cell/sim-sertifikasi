<?php

use App\Enums\CertificateStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->string('certificate_number', 50)->unique();
            $table->foreignId('certification_decision_id')->unique()->constrained('certification_decisions')->restrictOnDelete();
            $table->foreignId('registration_id')->constrained('registrations')->restrictOnDelete();
            $table->foreignId('applicant_id')->constrained('applicants')->restrictOnDelete();
            $table->foreignId('scheme_id')->constrained('schemes')->restrictOnDelete();
            $table->foreignId('certificate_template_id')->nullable()->constrained('certificate_templates')->nullOnDelete();
            $table->string('status', 30)->default(CertificateStatus::NotIssued->value);
            $table->timestamp('issued_at')->nullable();
            $table->date('valid_from')->nullable();
            $table->date('valid_until')->nullable();
            $table->string('file_path')->nullable();
            $table->string('qr_code_path')->nullable();
            $table->string('verification_code', 100)->nullable()->unique();
            $table->string('verification_url')->nullable();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('revoked_at')->nullable();
            $table->text('revocation_reason')->nullable();
            $table->jsonb('metadata')->nullable();
            $table->timestamps();

            $table->index('registration_id');
            $table->index('applicant_id');
            $table->index('scheme_id');
            $table->index('certificate_template_id');
            $table->index('status');
            $table->index('issued_at');
            $table->index('valid_until');
            $table->index('issued_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificates');
    }
};
