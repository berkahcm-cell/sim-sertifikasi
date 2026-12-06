<?php

use App\Enums\EntityStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tuks', function (Blueprint $table) {
            $table->id();
            // Business rule: one mitra owns exactly one TUK.
            $table->foreignId('mitra_id')->unique()->constrained('mitras')->restrictOnDelete();
            $table->string('code', 50)->unique();
            $table->string('name');
            $table->text('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('province', 100)->nullable();
            $table->string('postal_code', 10)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('contact_person', 150)->nullable();
            $table->unsignedInteger('capacity')->nullable();
            $table->jsonb('facilities')->nullable();
            $table->string('status', 30)->default(EntityStatus::Active->value);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index('name');
            $table->index('status');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tuks');
    }
};
