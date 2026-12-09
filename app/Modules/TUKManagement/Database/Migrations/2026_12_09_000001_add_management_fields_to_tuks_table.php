<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sprint 07 menambah field profil/verifikasi TUK yang belum tersedia pada
     * Sprint 02. Migration ini aman pada database berisi data: nilai status
     * lama dipetakan ke status TUK baru tanpa menghapus baris apa pun.
     */
    public function up(): void
    {
        Schema::table('tuks', function (Blueprint $table) {
            $table->string('type', 50)->nullable()->after('name');
            $table->string('district', 100)->nullable()->after('city');
            $table->string('village', 100)->nullable()->after('district');
            $table->string('contact_position', 100)->nullable()->after('contact_person');
            $table->string('contact_phone', 30)->nullable()->after('contact_position');
            $table->string('contact_email', 150)->nullable()->after('contact_phone');
            $table->timestamp('submitted_at')->nullable()->after('is_active');
            $table->timestamp('verified_at')->nullable()->after('submitted_at');
            $table->foreignId('verified_by')->nullable()->after('verified_at')
                ->constrained('users')->nullOnDelete();
            $table->date('valid_from')->nullable()->after('verified_by');
            $table->date('valid_until')->nullable()->after('valid_from');
            $table->text('notes')->nullable()->after('valid_until');

            $table->index('type');
        });

        // Pemetaan status lama ke status TUK Sprint 07.
        DB::table('tuks')->where('status', 'active')->update(['status' => 'aktif']);
        DB::table('tuks')->where('status', 'inactive')->update(['status' => 'nonaktif']);
        DB::table('tuks')->where('status', 'suspended')->update(['status' => 'ditangguhkan']);
        DB::table('tuks')->whereIn('status', ['terminated', 'expired', 'archived'])->update(['status' => 'nonaktif']);
        DB::table('tuks')->where('status', 'rejected')->update(['status' => 'ditolak']);

        // is_active tetap dipertahankan untuk kompatibilitas dashboard, tetapi
        // hanya status aktif yang dianggap operasional.
        DB::table('tuks')->where('status', 'aktif')->update(['is_active' => true]);
        DB::table('tuks')->where('status', '!=', 'aktif')->update(['is_active' => false]);

        Schema::table('tuks', function (Blueprint $table) {
            $table->string('status', 30)->default('draft')->change();
        });
    }

    public function down(): void
    {
        DB::table('tuks')->where('status', 'aktif')->update(['status' => 'active']);
        DB::table('tuks')->where('status', 'nonaktif')->update(['status' => 'inactive']);
        DB::table('tuks')->where('status', 'ditangguhkan')->update(['status' => 'suspended']);
        DB::table('tuks')->where('status', 'draft')->update(['status' => 'active']);
        DB::table('tuks')->where('status', 'menunggu_verifikasi')->update(['status' => 'active']);
        DB::table('tuks')->where('status', 'perlu_perbaikan')->update(['status' => 'active']);
        DB::table('tuks')->where('status', 'ditolak')->update(['status' => 'inactive']);

        Schema::table('tuks', function (Blueprint $table) {
            $table->string('status', 30)->default('active')->change();
        });

        Schema::table('tuks', function (Blueprint $table) {
            $table->dropForeign(['verified_by']);
            $table->dropIndex(['type']);
            $table->dropColumn([
                'type',
                'district',
                'village',
                'contact_position',
                'contact_phone',
                'contact_email',
                'submitted_at',
                'verified_at',
                'verified_by',
                'valid_from',
                'valid_until',
                'notes',
            ]);
        });
    }
};
