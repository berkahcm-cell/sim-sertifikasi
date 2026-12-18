<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applicants', function (Blueprint $table) {
            $table->string('applicant_number', 50)->nullable()->unique()->after('id');
            $table->string('whatsapp', 30)->nullable()->after('phone');
            $table->string('citizenship', 50)->nullable()->default('WNI')->after('gender');
            $table->string('religion', 50)->nullable()->after('citizenship');
            $table->string('marital_status', 30)->nullable()->after('religion');
            $table->string('profile_status', 30)->default('draft')->after('status');
            $table->timestamp('profile_verified_at')->nullable()->after('profile_status');
            $table->foreignId('profile_verified_by')->nullable()->after('profile_verified_at')->constrained('users')->nullOnDelete();
            $table->text('profile_revision_notes')->nullable()->after('profile_verified_by');

            // Pendidikan lanjutan dan data pekerjaan (Sprint 11A).
            $table->string('program_study', 150)->nullable()->after('education_level');
            $table->unsignedSmallInteger('graduation_year')->nullable()->after('program_study');
            $table->string('diploma_number', 100)->nullable()->after('graduation_year');
            $table->string('employment_status', 50)->nullable()->after('occupation');
            $table->string('employment_field', 150)->nullable()->after('employment_status');
            $table->text('company_address')->nullable()->after('employment_field');
            $table->text('work_experience')->nullable()->after('company_address');

            $table->index('profile_status');
            $table->index('education_level');
            $table->index('employment_status');
        });

        // Backfill additive data for existing applicants. Numbers follow the
        // configured format per year and remain unique; existing profile rows
        // are marked complete when their required fields are filled.
        $format = (string) config('sim_serti.applicant_number.format', 'ASE-{org}-{year}-{sequence}');
        $org = (string) config('sim_serti.applicant_number.organization_code', 'KMS');
        $length = max((int) config('sim_serti.applicant_number.sequence_length', 6), 1);
        $sequences = [];

        DB::table('applicants')->orderBy('id')->get()->each(function ($row) use ($format, $org, $length, &$sequences): void {
            $year = $row->created_at ? date('Y', strtotime((string) $row->created_at)) : date('Y');
            $sequences[$year] = ($sequences[$year] ?? 0) + 1;
            $prefix = str_replace(
                ['{org}', '{year}', '{prefix}', '{month}', '{day}'],
                [$org, $year, (string) config('sim_serti.applicant_number.prefix', 'ASE'), date('m'), date('d')],
                explode('{sequence}', $format, 2)[0] ?? $format,
            );

            $required = ['name', 'nik', 'birth_place', 'birth_date', 'gender', 'address', 'province', 'city', 'district', 'village', 'phone', 'email', 'education_level'];
            $complete = true;

            foreach ($required as $field) {
                if (blank($row->{$field} ?? null)) {
                    $complete = false;
                    break;
                }
            }

            DB::table('applicants')->where('id', $row->id)->update([
                'applicant_number' => $row->applicant_number ?: $prefix.str_pad((string) $sequences[$year], $length, '0', STR_PAD_LEFT),
                'citizenship' => $row->citizenship ?? 'WNI',
                'profile_status' => $row->profile_status && $row->profile_status !== 'draft'
                    ? $row->profile_status
                    : ($complete ? 'complete' : 'incomplete'),
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('applicants', function (Blueprint $table) {
            $table->dropForeign(['profile_verified_by']);
            $table->dropUnique(['applicant_number']);
            $table->dropIndex(['profile_status']);
            $table->dropIndex(['education_level']);
            $table->dropIndex(['employment_status']);

            $table->dropColumn([
                'applicant_number',
                'whatsapp',
                'citizenship',
                'religion',
                'marital_status',
                'profile_status',
                'profile_verified_at',
                'profile_verified_by',
                'profile_revision_notes',
                'program_study',
                'graduation_year',
                'diploma_number',
                'employment_status',
                'employment_field',
                'company_address',
                'work_experience',
            ]);
        });
    }
};
