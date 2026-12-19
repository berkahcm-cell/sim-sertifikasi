<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certification_fees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scheme_id')->constrained('schemes')->restrictOnDelete();
            $table->foreignId('mitra_id')->nullable()->constrained('mitras')->nullOnDelete();
            $table->string('fee_name', 150);
            $table->text('fee_description')->nullable();
            $table->decimal('amount', 15, 2);
            $table->char('currency', 3)->default('IDR');
            $table->date('effective_from');
            $table->date('effective_until')->nullable();
            $table->string('status', 20)->default('active');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['scheme_id', 'status', 'effective_from'], 'certification_fees_scheme_status_effective_idx');
            $table->index('mitra_id');
            $table->index('effective_until');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certification_fees');
    }
};
