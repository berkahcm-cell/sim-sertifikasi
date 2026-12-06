<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_instruments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scheme_id')->constrained('schemes')->restrictOnDelete();
            $table->foreignId('competency_unit_id')->nullable()->constrained('competency_units')->nullOnDelete();
            $table->foreignId('competency_element_id')->nullable()->constrained('competency_elements')->nullOnDelete();
            $table->string('code', 50)->unique();
            $table->string('title');
            $table->string('type', 50)->default('observation');
            $table->text('description')->nullable();
            $table->string('method', 50)->nullable();
            $table->text('instructions')->nullable();
            $table->decimal('max_score', 5, 2)->nullable();
            $table->decimal('weight', 5, 2)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('scheme_id');
            $table->index('competency_unit_id');
            $table->index('competency_element_id');
            $table->index('type');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_instruments');
    }
};
