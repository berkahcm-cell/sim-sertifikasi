<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sprint 09 melengkapi field manajemen skema yang belum tersedia pada
     * Sprint 02. Migration ini aditif dan memetakan status lama ke status
     * skema baru tanpa menghapus baris atau relasi yang sudah ada.
     */
    public function up(): void
    {
        Schema::table('schemes', function (Blueprint $table): void {
            if (! Schema::hasColumn('schemes', 'document_number')) {
                $table->string('document_number', 100)->nullable()->after('requirements');
            }

            if (! Schema::hasColumn('schemes', 'review_date')) {
                $table->date('review_date')->nullable()->after('effective_until');
            }

            if (! Schema::hasColumn('schemes', 'notes')) {
                $table->text('notes')->nullable()->after('review_date');
            }

            if (! Schema::hasColumn('schemes', 'submitted_at')) {
                $table->timestamp('submitted_at')->nullable()->after('notes');
            }

            if (! Schema::hasColumn('schemes', 'verified_at')) {
                $table->timestamp('verified_at')->nullable()->after('submitted_at');
            }

            if (! Schema::hasColumn('schemes', 'verified_by')) {
                $table->foreignId('verified_by')->nullable()->after('verified_at')
                    ->constrained('users')->nullOnDelete();
            }

            if (! Schema::hasColumn('schemes', 'published_at')) {
                $table->timestamp('published_at')->nullable()->after('verified_by');
            }
        });

        Schema::table('schemes', function (Blueprint $table): void {
            $table->index('review_date', 'schemes_review_date_index');
            $table->index('published_at', 'schemes_published_at_index');
        });

        // Pemetaan status EntityStatus lama ke SchemeStatus Sprint 09.
        DB::table('schemes')->where('status', 'active')->update(['status' => 'aktif']);
        DB::table('schemes')->where('status', 'inactive')->update(['status' => 'nonaktif']);
        DB::table('schemes')->where('status', 'suspended')->update(['status' => 'ditangguhkan']);
        DB::table('schemes')->where('status', 'expired')->update(['status' => 'kedaluwarsa']);
        DB::table('schemes')->whereIn('status', ['terminated', 'archived'])->update(['status' => 'nonaktif']);

        DB::table('schemes')->where('status', 'aktif')->update([
            'is_active' => true,
            'published_at' => DB::raw('COALESCE(published_at, updated_at, created_at)'),
        ]);
        DB::table('schemes')->where('status', '!=', 'aktif')->update(['is_active' => false]);

        Schema::table('schemes', function (Blueprint $table): void {
            $table->string('status', 30)->default('draft')->change();
        });
    }

    public function down(): void
    {
        DB::table('schemes')->where('status', 'aktif')->update(['status' => 'active']);
        DB::table('schemes')->where('status', 'nonaktif')->update(['status' => 'inactive']);
        DB::table('schemes')->where('status', 'ditangguhkan')->update(['status' => 'suspended']);
        DB::table('schemes')->where('status', 'kedaluwarsa')->update(['status' => 'expired']);
        DB::table('schemes')->whereIn('status', ['draft', 'menunggu_verifikasi', 'perlu_perbaikan'])
            ->update(['status' => 'active']);

        Schema::table('schemes', function (Blueprint $table): void {
            $table->string('status', 30)->default('active')->change();
        });

        Schema::table('schemes', function (Blueprint $table): void {
            $table->dropForeign(['verified_by']);
            $table->dropIndex('schemes_review_date_index');
            $table->dropIndex('schemes_published_at_index');
            $table->dropColumn([
                'document_number',
                'review_date',
                'notes',
                'submitted_at',
                'verified_at',
                'verified_by',
                'published_at',
            ]);
        });
    }
};
