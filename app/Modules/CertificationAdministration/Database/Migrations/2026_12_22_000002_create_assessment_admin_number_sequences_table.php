<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_admin_number_sequences', function (Blueprint $table): void {
            $table->id();
            $table->string('document_type', 60);
            $table->string('period', 10);
            $table->string('prefix', 30);
            $table->string('format', 150);
            $table->unsignedBigInteger('sequence')->default(0);
            $table->unsignedSmallInteger('sequence_length')->default(5);
            $table->string('organization_code', 30)->default('KOM');
            $table->timestamp('last_generated_at')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['document_type', 'period']);
            $table->index('prefix');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_admin_number_sequences');
    }
};
