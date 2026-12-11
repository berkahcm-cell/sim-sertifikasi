<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sprint 10 melengkapi tabel hierarki kompetensi yang sudah ada sejak
     * Sprint 02. Migration ini aditif: tidak menghapus kolom, baris, atau
     * relasi lama. Soft delete dipakai agar data referensi dapat diarsipkan
     * tanpa memutus referensi historis asesmen.
     */
    public function up(): void
    {
        Schema::table('competency_units', function (Blueprint $table): void {
            if (! Schema::hasColumn('competency_units', 'standard_reference')) {
                $table->string('standard_reference', 255)->nullable()->after('description');
            }

            if (! Schema::hasColumn('competency_units', 'standard_version')) {
                $table->string('standard_version', 50)->nullable()->after('standard_reference');
            }

            if (! Schema::hasColumn('competency_units', 'assessment_reference')) {
                $table->text('assessment_reference')->nullable()->after('standard_version');
            }

            if (! Schema::hasColumn('competency_units', 'status')) {
                $table->string('status', 30)->default('aktif')->after('is_active');
            }

            if (! Schema::hasColumn('competency_units', 'created_by')) {
                $table->foreignId('created_by')->nullable()->after('status')
                    ->constrained('users')->nullOnDelete();
            }

            if (! Schema::hasColumn('competency_units', 'updated_by')) {
                $table->foreignId('updated_by')->nullable()->after('created_by')
                    ->constrained('users')->nullOnDelete();
            }

            if (! Schema::hasColumn('competency_units', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        Schema::table('competency_units', function (Blueprint $table): void {
            $table->index(['scheme_id', 'sort_order'], 'competency_units_scheme_sort_index');
            $table->index('status', 'competency_units_status_index');
        });

        Schema::table('competency_elements', function (Blueprint $table): void {
            if (! Schema::hasColumn('competency_elements', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        Schema::table('competency_elements', function (Blueprint $table): void {
            $table->index(['competency_unit_id', 'sort_order'], 'competency_elements_unit_sort_index');
        });

        Schema::table('performance_criteria', function (Blueprint $table): void {
            if (! Schema::hasColumn('performance_criteria', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        Schema::table('performance_criteria', function (Blueprint $table): void {
            $table->index(['competency_element_id', 'sort_order'], 'performance_criteria_element_sort_index');
        });

        // Selaraskan status baru dengan flag is_active lama tanpa menghapus data.
        DB::table('competency_units')->where('is_active', true)->update(['status' => 'aktif']);
        DB::table('competency_units')->where('is_active', false)->update(['status' => 'nonaktif']);
    }

    public function down(): void
    {
        Schema::table('performance_criteria', function (Blueprint $table): void {
            $table->dropIndex('performance_criteria_element_sort_index');
            $table->dropSoftDeletes();
        });

        Schema::table('competency_elements', function (Blueprint $table): void {
            $table->dropIndex('competency_elements_unit_sort_index');
            $table->dropSoftDeletes();
        });

        Schema::table('competency_units', function (Blueprint $table): void {
            $table->dropIndex('competency_units_scheme_sort_index');
            $table->dropIndex('competency_units_status_index');
            $table->dropForeign(['created_by']);
            $table->dropForeign(['updated_by']);
            $table->dropSoftDeletes();
            $table->dropColumn([
                'standard_reference',
                'standard_version',
                'assessment_reference',
                'status',
                'created_by',
                'updated_by',
            ]);
        });
    }
};
