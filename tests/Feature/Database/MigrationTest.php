<?php

namespace Tests\Feature\Database;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_sprint_two_tables_exist(): void
    {
        $tables = [
            'users',
            'mitras',
            'tuks',
            'assessors',
            'assessor_schemes',
            'schemes',
            'competency_units',
            'competency_elements',
            'performance_criteria',
            'assessment_instruments',
            'applicants',
            'registrations',
            'apl01_forms',
            'apl01_documents',
            'document_verifications',
            'apl02_forms',
            'apl02_answers',
            'assessment_schedules',
            'schedule_applicants',
            'schedule_assessors',
            'attendance_records',
            'assessments',
            'assessment_items',
            'assessment_evidences',
            'assessment_results',
            'assessor_recommendations',
            'certification_decisions',
            'certificates',
            'certificate_templates',
            'certificate_verifications',
            'payments',
            'payment_transactions',
            'notifications',
            'audit_logs',
            'system_settings',
            'file_attachments',
        ];

        foreach ($tables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Tabel {$table} tidak ditemukan.");
        }
    }

    public function test_users_table_has_organization_and_profile_columns(): void
    {
        foreach (['mitra_id', 'tuk_id', 'phone', 'position', 'is_active', 'last_login_at', 'deleted_at'] as $column) {
            $this->assertTrue(
                Schema::hasColumn('users', $column),
                "Kolom users.{$column} tidak ditemukan."
            );
        }
    }

    public function test_tuks_mitra_id_has_a_unique_index(): void
    {
        $uniqueIndex = collect(Schema::getIndexes('tuks'))
            ->first(fn (array $index): bool => $index['unique'] === true
                && $index['columns'] === ['mitra_id']);

        $this->assertNotNull($uniqueIndex, 'Unique index pada tuks.mitra_id tidak ditemukan.');
    }

    public function test_money_columns_use_decimal_type(): void
    {
        $columns = collect(Schema::getColumns('payments'))
            ->keyBy('name');

        $this->assertSame('numeric', $columns['amount']['type_name']);
    }
}
