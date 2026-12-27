<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applicant_import_batches', function (Blueprint $table): void {
            if (! Schema::hasColumn('applicant_import_batches', 'import_type')) {
                $table->string('import_type', 20)->default('applicant')->after('id');
            }
            if (! Schema::hasColumn('applicant_import_batches', 'original_extension')) {
                $table->string('original_extension', 10)->nullable()->after('original_name');
            }
            if (! Schema::hasColumn('applicant_import_batches', 'mime_type')) {
                $table->string('mime_type', 100)->nullable()->after('original_extension');
            }
            if (! Schema::hasColumn('applicant_import_batches', 'file_size')) {
                $table->unsignedBigInteger('file_size')->default(0)->after('mime_type');
            }
            if (! Schema::hasColumn('applicant_import_batches', 'mode')) {
                $table->string('mode', 30)->default('add_only')->after('status');
            }
            if (! Schema::hasColumn('applicant_import_batches', 'updated_rows')) {
                $table->unsignedInteger('updated_rows')->default(0)->after('imported_rows');
            }
            if (! Schema::hasColumn('applicant_import_batches', 'mapping')) {
                $table->jsonb('mapping')->nullable()->after('mode');
            }
            if (! Schema::hasColumn('applicant_import_batches', 'options')) {
                $table->jsonb('options')->nullable()->after('mapping');
            }
            if (! Schema::hasColumn('applicant_import_batches', 'report_path')) {
                $table->string('report_path')->nullable()->after('path');
            }
        });

        Schema::table('applicant_import_batches', function (Blueprint $table): void {
            $table->index(['import_type', 'status'], 'applicant_import_batches_type_status_index');
            $table->index(['import_type', 'created_at'], 'applicant_import_batches_type_created_index');
        });
    }

    public function down(): void
    {
        Schema::table('applicant_import_batches', function (Blueprint $table): void {
            $table->dropIndex('applicant_import_batches_type_status_index');
            $table->dropIndex('applicant_import_batches_type_created_index');
        });

        Schema::table('applicant_import_batches', function (Blueprint $table): void {
            $table->dropColumn([
                'import_type',
                'original_extension',
                'mime_type',
                'file_size',
                'mode',
                'updated_rows',
                'mapping',
                'options',
                'report_path',
            ]);
        });
    }
};
