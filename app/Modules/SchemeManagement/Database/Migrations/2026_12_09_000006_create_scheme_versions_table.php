<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Riwayat versi skema disimpan sebagai snapshot imutabel. Registrasi dan
     * asesmen saat ini masih merujuk schemes.id; relasi scheme_version_id pada
     * proses tersebut disiapkan untuk Sprint pendaftaran/asesmen agar rekaman
     * lama dapat tetap merujuk versi yang tepat.
     */
    public function up(): void
    {
        Schema::create('scheme_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('scheme_id')->constrained('schemes')->cascadeOnDelete();
            $table->string('version', 20);
            $table->string('code', 50);
            $table->string('name');
            $table->string('type', 50)->nullable();
            $table->text('description')->nullable();
            $table->text('requirements')->nullable();
            $table->string('document_number', 100)->nullable();
            $table->date('effective_from')->nullable();
            $table->date('effective_until')->nullable();
            $table->date('review_date')->nullable();
            $table->text('change_reason')->nullable();
            $table->boolean('is_current')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('superseded_at')->nullable();
            $table->timestamps();

            $table->unique(['scheme_id', 'version']);
            $table->index(['scheme_id', 'is_current']);
            $table->index('published_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scheme_versions');
    }
};
