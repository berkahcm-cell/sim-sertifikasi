<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('apl02_forms', function (Blueprint $table): void {
            $table->foreignId('applicant_id')->nullable()->after('registration_id')
                ->constrained('applicants')->nullOnDelete();
            $table->foreignId('apl01_form_id')->nullable()->after('applicant_id')
                ->constrained('apl01_forms')->nullOnDelete();
            $table->string('form_number', 100)->nullable()->unique()->after('apl01_form_id');
            $table->foreignId('scheme_id')->nullable()->after('form_number')
                ->constrained('schemes')->nullOnDelete();
            $table->foreignId('scheme_version_id')->nullable()->after('scheme_id')
                ->constrained('scheme_versions')->nullOnDelete();
            $table->string('form_version', 20)->default('1.0')->after('scheme_version_id');
            $table->timestamp('started_at')->nullable()->after('form_version');
            $table->jsonb('snapshot')->nullable()->after('data');
            $table->foreignId('created_by')->nullable()->after('review_notes')
                ->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->after('created_by')
                ->constrained('users')->nullOnDelete();

            $table->index('applicant_id');
            $table->index('apl01_form_id');
            $table->index('scheme_id');
            $table->index('scheme_version_id');
            $table->index('created_by');
            $table->index('updated_by');
        });

        Schema::table('apl02_answers', function (Blueprint $table): void {
            $table->text('evidence_description')->nullable()->after('evidence_notes');
            $table->text('experience_reference')->nullable()->after('evidence_description');
            $table->text('applicant_notes')->nullable()->after('experience_reference');
        });

        // Backfill ringan untuk formulir lama tanpa mengubah/menghapus data.
        DB::table('apl02_forms')->whereNull('applicant_id')->update([
            'applicant_id' => DB::raw('(select applicant_id from registrations where registrations.id = apl02_forms.registration_id)'),
        ]);

        DB::table('apl02_forms')->whereNull('scheme_id')->update([
            'scheme_id' => DB::raw('(select scheme_id from registrations where registrations.id = apl02_forms.registration_id)'),
        ]);

        DB::table('apl02_forms')->whereNull('scheme_version_id')->update([
            'scheme_version_id' => DB::raw('(select scheme_version_id from registrations where registrations.id = apl02_forms.registration_id)'),
        ]);

        DB::table('apl02_forms')->whereNull('apl01_form_id')->update([
            'apl01_form_id' => DB::raw('(select id from apl01_forms where apl01_forms.registration_id = apl02_forms.registration_id limit 1)'),
        ]);

        DB::table('apl02_forms')->whereNull('form_number')->update([
            'form_number' => DB::raw("'APL02/' || (select registration_number from registrations where registrations.id = apl02_forms.registration_id)"),
        ]);
    }

    public function down(): void
    {
        Schema::table('apl02_answers', function (Blueprint $table): void {
            $table->dropColumn(['evidence_description', 'experience_reference', 'applicant_notes']);
        });

        Schema::table('apl02_forms', function (Blueprint $table): void {
            $table->dropForeign(['applicant_id']);
            $table->dropForeign(['apl01_form_id']);
            $table->dropForeign(['scheme_id']);
            $table->dropForeign(['scheme_version_id']);
            $table->dropForeign(['created_by']);
            $table->dropForeign(['updated_by']);
            $table->dropUnique(['form_number']);
            $table->dropIndex(['applicant_id']);
            $table->dropIndex(['apl01_form_id']);
            $table->dropIndex(['scheme_id']);
            $table->dropIndex(['scheme_version_id']);
            $table->dropIndex(['created_by']);
            $table->dropIndex(['updated_by']);
            $table->dropColumn([
                'applicant_id',
                'apl01_form_id',
                'form_number',
                'scheme_id',
                'scheme_version_id',
                'form_version',
                'started_at',
                'snapshot',
                'created_by',
                'updated_by',
            ]);
        });
    }
};
