<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('competency_elements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competency_unit_id')->constrained('competency_units')->cascadeOnDelete();
            $table->string('code', 50)->nullable();
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index('competency_unit_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('competency_elements');
    }
};
