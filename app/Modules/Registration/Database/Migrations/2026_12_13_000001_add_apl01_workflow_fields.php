<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('apl01_requirements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scheme_id')->constrained('schemes')->cascadeOnDelete();
            $table->string('code', 50);
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->boolean('is_required')->default(true);
            $table->string('allowed_file_types', 100)->default('pdf,jpg,jpeg,png');
            $table->unsignedInteger('max_file_size')->default(5120);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sequence_number')->default(0);
            $table->timestamps();

            $table->unique(['scheme_id', 'code']);
            $table->index('scheme_id');
            $table->index('is_active');
            $table->index('sequence_number');
        });

        Schema::table('apl01_forms', function (Blueprint $table) {
            $table->foreignId('applicant_id')->nullable()->after('registration_id')->constrained('applicants')->nullOnDelete();
            $table->string('form_number', 100)->nullable()->unique()->after('applicant_id');
            $table->string('form_version', 20)->default('1.0')->after('form_number');
            $table->string('purpose', 50)->nullable()->after('form_version');
            $table->jsonb('personal_data_snapshot')->nullable()->after('purpose');
            $table->jsonb('employment_data')->nullable()->after('personal_data_snapshot');
            $table->string('statement_version', 20)->nullable()->after('employment_data');
            $table->timestamp('statement_accepted_at')->nullable()->after('statement_version');
            $table->foreignId('statement_accepted_by')->nullable()->after('statement_accepted_at')->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->after('review_notes')->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();

            $table->index('applicant_id');
            $table->index('purpose');
            $table->index('created_by');
            $table->index('updated_by');
        });

        Schema::table('apl01_documents', function (Blueprint $table) {
            $table->foreignId('apl01_requirement_id')->nullable()->after('apl01_form_id')->constrained('apl01_requirements')->nullOnDelete();
            $table->index('apl01_requirement_id');
        });

        Schema::create('apl01_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('apl01_form_id')->constrained('apl01_forms')->cascadeOnDelete();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('verification_status', 30);
            $table->text('notes')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index('apl01_form_id');
            $table->index('reviewer_id');
            $table->index('verification_status');
            $table->index('reviewed_at');
        });

        // Backfill data lama tanpa mengubah atau menghapus record.
        DB::table('apl01_forms')->whereNull('applicant_id')->update([
            'applicant_id' => DB::raw('(select applicant_id from registrations where registrations.id = apl01_forms.registration_id)'),
        ]);

        DB::table('apl01_forms')->whereNull('form_number')->update([
            'form_number' => DB::raw("'APL01/' || (select registration_number from registrations where registrations.id = apl01_forms.registration_id)"),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('apl01_verifications');

        Schema::table('apl01_documents', function (Blueprint $table) {
            $table->dropForeign(['apl01_requirement_id']);
            $table->dropIndex(['apl01_requirement_id']);
            $table->dropColumn('apl01_requirement_id');
        });

        Schema::table('apl01_forms', function (Blueprint $table) {
            $table->dropForeign(['applicant_id']);
            $table->dropForeign(['statement_accepted_by']);
            $table->dropForeign(['created_by']);
            $table->dropForeign(['updated_by']);
            $table->dropUnique(['form_number']);
            $table->dropIndex(['applicant_id']);
            $table->dropIndex(['purpose']);
            $table->dropIndex(['created_by']);
            $table->dropIndex(['updated_by']);
            $table->dropColumn([
                'applicant_id',
                'form_number',
                'form_version',
                'purpose',
                'personal_data_snapshot',
                'employment_data',
                'statement_version',
                'statement_accepted_at',
                'statement_accepted_by',
                'created_by',
                'updated_by',
            ]);
        });

        Schema::dropIfExists('apl01_requirements');
    }
};
