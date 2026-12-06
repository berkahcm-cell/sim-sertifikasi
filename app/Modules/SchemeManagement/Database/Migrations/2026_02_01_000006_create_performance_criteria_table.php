<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('performance_criteria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competency_element_id')->constrained('competency_elements')->cascadeOnDelete();
            $table->string('code', 50)->nullable();
            $table->text('description');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index('competency_element_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('performance_criteria');
    }
};
