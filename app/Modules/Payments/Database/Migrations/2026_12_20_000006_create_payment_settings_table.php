<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_settings', function (Blueprint $table) {
            $table->id();
            $table->string('bank_name', 120)->nullable();
            $table->string('bank_account_name', 150)->nullable();
            $table->string('bank_account_number', 60)->nullable();
            $table->text('payment_instructions')->nullable();
            $table->unsignedSmallInteger('due_days')->default(7);
            $table->boolean('allow_cash')->default(true);
            $table->boolean('allow_partial')->default(true);
            $table->decimal('partial_minimum', 15, 2)->default(0);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_settings');
    }
};
