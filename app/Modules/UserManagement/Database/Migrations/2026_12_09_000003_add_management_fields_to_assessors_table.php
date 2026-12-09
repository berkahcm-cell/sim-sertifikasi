<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessors', function (Blueprint $table): void {
            if (! Schema::hasColumn('assessors', 'title')) {
                $table->string('title', 100)->nullable()->after('name');
            }
        });

        // Index tambahan untuk pencarian/filter yang sering dipakai tanpa
        // mengubah unique constraint yang sudah ada.
        Schema::table('assessors', function (Blueprint $table): void {
            $table->index('certificate_number', 'assessors_certificate_number_index');
            $table->index('certificate_expires_at', 'assessors_certificate_expires_index');
        });

        // Selaraskan status lama EntityStatus dengan AssessorStatus.
        DB::table('assessors')->where('status', 'terminated')->update(['status' => 'inactive']);
        DB::table('assessors')->where('status', 'active')->update(['is_active' => true]);
        DB::table('assessors')->whereIn('status', ['inactive', 'suspended', 'expired', 'archived'])
            ->update(['is_active' => false]);
    }

    public function down(): void
    {
        Schema::table('assessors', function (Blueprint $table): void {
            $table->dropIndex('assessors_certificate_number_index');
            $table->dropIndex('assessors_certificate_expires_index');
        });

        Schema::table('assessors', function (Blueprint $table): void {
            $table->dropColumn('title');
        });
    }
};
