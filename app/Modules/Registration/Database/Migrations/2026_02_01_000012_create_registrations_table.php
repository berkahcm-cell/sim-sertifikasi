<?php

use App\Enums\RegistrationStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            $table->string('registration_number', 50)->unique();
            $table->foreignId('applicant_id')->constrained('applicants')->restrictOnDelete();
            // Nullable to support self-registration without a partner.
            $table->foreignId('mitra_id')->nullable()->constrained('mitras')->nullOnDelete();
            $table->foreignId('scheme_id')->constrained('schemes')->restrictOnDelete();
            $table->foreignId('tuk_id')->nullable()->constrained('tuks')->nullOnDelete();
            $table->string('status', 30)->default(RegistrationStatus::Draft->value);
            $table->timestamp('registered_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('rejection_reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('applicant_id');
            $table->index('mitra_id');
            $table->index('scheme_id');
            $table->index('tuk_id');
            $table->index('status');
            $table->index('registered_at');
            $table->index('verified_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registrations');
    }
};
