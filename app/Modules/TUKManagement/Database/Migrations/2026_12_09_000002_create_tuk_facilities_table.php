<?php

use App\Enums\TukFacilityStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tuk_facilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tuk_id')->constrained('tuks')->cascadeOnDelete();
            $table->string('name');
            $table->string('category', 50);
            $table->text('description')->nullable();
            $table->unsignedInteger('quantity')->nullable();
            $table->string('condition', 30)->default(TukFacilityStatus::Good->value);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('category');
            $table->index('condition');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tuk_facilities');
    }
};
