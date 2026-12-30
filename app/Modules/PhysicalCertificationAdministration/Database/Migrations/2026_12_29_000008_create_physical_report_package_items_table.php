<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('physical_report_package_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('physical_report_package_id')->constrained('physical_report_packages')->cascadeOnDelete();
            $table->foreignId('physical_document_record_id')->nullable()->constrained('physical_document_records')->nullOnDelete();
            $table->string('document_type', 60);
            $table->string('title', 200);
            $table->unsignedInteger('sort_order')->default(1);
            $table->boolean('include')->default(true);
            $table->jsonb('snapshot')->nullable();
            $table->string('document_status', 30)->nullable();
            $table->string('document_number', 100)->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->text('warning')->nullable();
            $table->timestamps();
            $table->index(['physical_report_package_id', 'sort_order'], 'physical_package_items_pkg_order_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('physical_report_package_items');
    }
};
