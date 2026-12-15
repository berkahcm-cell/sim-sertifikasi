<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_instrument_sections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('assessment_instrument_id')->constrained('assessment_instruments')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedInteger('sequence')->default(0);
            $table->boolean('is_required')->default(true);
            $table->timestamps();

            $table->index('assessment_instrument_id');
            $table->index('sequence');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_instrument_sections');
    }
};
