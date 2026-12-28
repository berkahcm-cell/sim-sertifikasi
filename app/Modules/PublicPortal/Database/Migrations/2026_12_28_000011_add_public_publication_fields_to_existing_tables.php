<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessment_schedules', function (Blueprint $table): void {
            if (! Schema::hasColumn('assessment_schedules', 'is_public')) {
                $table->boolean('is_public')->default(false)->after('cancellation_reason');
            }
            if (! Schema::hasColumn('assessment_schedules', 'public_published_at')) {
                $table->timestamp('public_published_at')->nullable()->after('is_public');
            }
            if (! Schema::hasColumn('assessment_schedules', 'show_schedule_number_public')) {
                $table->boolean('show_schedule_number_public')->default(false)->after('public_published_at');
            }
            if (! Schema::hasColumn('assessment_schedules', 'show_mitra_public')) {
                $table->boolean('show_mitra_public')->default(false)->after('show_schedule_number_public');
            }
            if (! Schema::hasColumn('assessment_schedules', 'show_assessor_public')) {
                $table->boolean('show_assessor_public')->default(false)->after('show_mitra_public');
            }

            $table->index(['is_public', 'public_published_at'], 'assessment_schedules_public_visibility_idx');
        });

        Schema::table('certification_fees', function (Blueprint $table): void {
            if (! Schema::hasColumn('certification_fees', 'is_public')) {
                $table->boolean('is_public')->default(false)->after('status');
            }

            $table->index(['scheme_id', 'is_public'], 'certification_fees_public_idx');
        });
    }

    public function down(): void
    {
        Schema::table('assessment_schedules', function (Blueprint $table): void {
            $table->dropIndex('assessment_schedules_public_visibility_idx');
            $table->dropColumn([
                'is_public',
                'public_published_at',
                'show_schedule_number_public',
                'show_mitra_public',
                'show_assessor_public',
            ]);
        });

        Schema::table('certification_fees', function (Blueprint $table): void {
            $table->dropIndex('certification_fees_public_idx');
            $table->dropColumn('is_public');
        });
    }
};
