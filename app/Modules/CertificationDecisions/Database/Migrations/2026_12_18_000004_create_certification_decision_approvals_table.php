<?php

use App\Enums\CertificationDecisionApprovalStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certification_decision_approvals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('certification_decision_id')->constrained('certification_decisions')->cascadeOnDelete();
            $table->foreignId('approver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('approval_level')->default(1);
            $table->string('approval_status', 30)->default(CertificationDecisionApprovalStatus::Pending->value);
            $table->text('notes')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->jsonb('metadata')->nullable();
            $table->timestamps();

            $table->index('certification_decision_id');
            $table->index('approver_id');
            $table->index('approval_status');
            $table->index('approved_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certification_decision_approvals');
    }
};
