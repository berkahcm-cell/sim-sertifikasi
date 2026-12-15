<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessment_instruments', function (Blueprint $table): void {
            $table->foreignId('scheme_version_id')->nullable()->after('scheme_id')
                ->constrained('scheme_versions')->nullOnDelete();
            $table->string('instrument_type', 40)->nullable()->after('type');
            $table->string('version', 20)->default('1.0')->after('instrument_type');
            $table->string('status', 30)->default('active')->after('version');
            $table->date('effective_date')->nullable()->after('status');
            $table->date('expired_date')->nullable()->after('effective_date');
            $table->foreignId('created_by')->nullable()->after('is_active')
                ->constrained('users')->nullOnDelete();

            $table->index('scheme_version_id');
            $table->index('instrument_type');
            $table->index('status');
            $table->index('created_by');
        });
    }

    public function down(): void
    {
        Schema::table('assessment_instruments', function (Blueprint $table): void {
            $table->dropIndex(['scheme_version_id']);
            $table->dropIndex(['instrument_type']);
            $table->dropIndex(['status']);
            $table->dropIndex(['created_by']);
            $table->dropConstrainedForeignId('scheme_version_id');
            $table->dropConstrainedForeignId('created_by');
            $table->dropColumn([
                'instrument_type',
                'version',
                'status',
                'effective_date',
                'expired_date',
            ]);
        });
    }
};
