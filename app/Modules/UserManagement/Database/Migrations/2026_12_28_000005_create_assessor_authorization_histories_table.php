<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessor_authorization_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('assessor_id')->constrained('assessors')->cascadeOnDelete();
            $table->foreignId('scheme_id')->nullable()->constrained('schemes')->nullOnDelete();
            $table->foreignId('batch_id')->nullable()->constrained('applicant_import_batches')->nullOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 50);
            $table->string('competency_field', 200)->nullable();
            $table->date('authorized_from')->nullable();
            $table->date('authorized_to')->nullable();
            $table->string('requested_status', 30)->nullable();
            $table->jsonb('details')->nullable();
            $table->timestamps();

            $table->index(['assessor_id', 'created_at']);
            $table->index('scheme_id');
            $table->index('action');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessor_authorization_histories');
    }
};
