<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_admin_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 60)->unique();
            $table->string('name', 150);
            $table->string('document_type', 60);
            $table->unsignedInteger('version')->default(1);
            $table->boolean('is_active')->default(true);
            $table->string('paper_size', 10)->default('A4');
            $table->string('orientation', 20)->default('portrait');
            $table->string('header_title', 200)->nullable();
            $table->string('header_subtitle', 200)->nullable();
            $table->text('kop_text')->nullable();
            $table->text('header_html')->nullable();
            $table->text('footer_text')->nullable();
            $table->string('logo_path', 255)->nullable();
            $table->string('logo_mime', 100)->nullable();
            $table->jsonb('signer_config')->nullable();
            $table->jsonb('settings')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['document_type', 'is_active']);
            $table->index('version');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_admin_templates');
    }
};
