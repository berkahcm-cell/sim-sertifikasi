<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sprint 06 menambah field kelembagaan yang belum tersedia pada Sprint 02.
     * Migration ini aman dijalankan pada database berisi data: nilai status
     * lama dipetakan ke status mitra baru tanpa menghapus baris apa pun.
     */
    public function up(): void
    {
        Schema::table('mitras', function (Blueprint $table) {
            $table->string('institution_type', 50)->nullable()->after('name');
            $table->string('district', 100)->nullable()->after('city');
            $table->string('village', 100)->nullable()->after('district');
            $table->string('website', 150)->nullable()->after('email');
            $table->string('leader_name', 150)->nullable()->after('contact_person');
            $table->string('leader_position', 100)->nullable()->after('leader_name');
            $table->string('contact_position', 100)->nullable()->after('leader_position');
            $table->string('contact_email', 150)->nullable()->after('contact_position');
            $table->string('legal_number', 100)->nullable()->after('contact_email');
            $table->date('legal_date')->nullable()->after('legal_number');

            $table->index('institution_type');
        });

        // Pemetaan nilai lama ke status mitra Sprint 06.
        DB::table('mitras')->where('status', 'active')->update(['status' => 'aktif']);
        DB::table('mitras')->where('status', 'inactive')->update(['status' => 'nonaktif']);
        DB::table('mitras')->where('status', 'suspended')->update(['status' => 'ditangguhkan']);
        DB::table('mitras')->whereIn('status', ['terminated', 'expired', 'archived', 'rejected'])->update(['status' => 'nonaktif']);

        // is_active tetap dipertahankan untuk kompatibilitas dashboard, tetapi
        // hanya status aktif yang dianggap operasional.
        DB::table('mitras')->where('status', 'aktif')->update(['is_active' => true]);
        DB::table('mitras')->where('status', '!=', 'aktif')->update(['is_active' => false]);

        Schema::table('mitras', function (Blueprint $table) {
            $table->string('status', 30)->default('draft')->change();
        });
    }

    public function down(): void
    {
        DB::table('mitras')->where('status', 'aktif')->update(['status' => 'active']);
        DB::table('mitras')->where('status', 'nonaktif')->update(['status' => 'inactive']);
        DB::table('mitras')->where('status', 'ditangguhkan')->update(['status' => 'suspended']);
        DB::table('mitras')->where('status', 'draft')->update(['status' => 'active']);
        DB::table('mitras')->where('status', 'menunggu_verifikasi')->update(['status' => 'active']);
        DB::table('mitras')->where('status', 'ditolak')->update(['status' => 'inactive']);
        DB::table('mitras')->where('status', 'aktif')->update(['status' => 'active']);
        DB::table('mitras')->where('status', 'nonaktif')->update(['status' => 'inactive']);

        Schema::table('mitras', function (Blueprint $table) {
            $table->string('status', 30)->default('active')->change();
        });

        Schema::table('mitras', function (Blueprint $table) {
            $table->dropIndex(['institution_type']);
            $table->dropColumn([
                'institution_type',
                'district',
                'village',
                'website',
                'leader_name',
                'leader_position',
                'contact_position',
                'contact_email',
                'legal_number',
                'legal_date',
            ]);
        });
    }
};
