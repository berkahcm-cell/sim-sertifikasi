<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificate_number_sequences', function (Blueprint $table): void {
            $table->id();
            $table->string('scope_key', 200)->unique();
            $table->string('format', 150);
            $table->string('scheme_code', 100);
            $table->string('period', 20);
            $table->bigInteger('sequence')->default(0);
            $table->timestamp('last_generated_at')->nullable();
            $table->timestamps();

            $table->index('scheme_code');
            $table->index('period');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificate_number_sequences');
    }
};
