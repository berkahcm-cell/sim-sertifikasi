<?php

use App\Enums\CertificateReplacementStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificate_replacements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('certificate_id')->constrained('certificates')->cascadeOnDelete();
            $table->foreignId('replacement_certificate_id')->nullable()
                ->constrained('certificates')->nullOnDelete();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reason');
            $table->string('status', 30)->default(CertificateReplacementStatus::Pending->value);
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->jsonb('metadata')->nullable();
            $table->timestamps();

            $table->index('certificate_id');
            $table->index('replacement_certificate_id');
            $table->index('requested_by');
            $table->index('status');
            $table->index('reviewed_by');
        });

        DB::statement(
            'CREATE UNIQUE INDEX certificate_replacements_pending_unique '
            ."ON certificate_replacements (certificate_id) WHERE status = 'pending'"
        );
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS certificate_replacements_pending_unique');
        Schema::dropIfExists('certificate_replacements');
    }
};
