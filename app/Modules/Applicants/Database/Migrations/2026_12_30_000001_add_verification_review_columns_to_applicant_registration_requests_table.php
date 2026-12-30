<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applicant_registration_requests', function (Blueprint $table): void {
            $table->string('verification_method', 30)->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('rejected_at')->nullable();
            $table->foreignId('rejected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('rejection_reason')->nullable();
            $table->unsignedInteger('resend_count')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('applicant_registration_requests', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('verified_by');
            $table->dropConstrainedForeignId('rejected_by');
            $table->dropColumn([
                'verification_method',
                'rejected_at',
                'rejection_reason',
                'resend_count',
            ]);
        });
    }
};
