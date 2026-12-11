<?php

namespace Database\Seeders;

use App\Enums\AssessorStatus;
use App\Enums\MitraStatus;
use App\Enums\SchemeStatus;
use App\Enums\TukStatus;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\SchemeManagement\Models\AssessmentInstrument;
use App\Modules\SchemeManagement\Models\CompetencyElement;
use App\Modules\SchemeManagement\Models\CompetencyUnit;
use App\Modules\SchemeManagement\Models\PerformanceCriterion;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\UserManagement\Models\Assessor;
use App\Modules\UserManagement\Models\AssessorScheme;
use Illuminate\Database\Seeder;

/**
 * Development-only reference data. Safe to run multiple times.
 * All records are explicitly marked with DEV and must not be used in production.
 */
class DevelopmentDataSeeder extends Seeder
{
    public function run(): void
    {
        $mitraA = Mitra::updateOrCreate(
            ['code' => 'MTR-DEV-001'],
            [
                'name' => 'Mitra Demo Nusantara (DEV)',
                'legal_name' => 'PT Mitra Demo Nusantara (DEV)',
                'email' => 'mitra.demo1@example.test',
                'phone' => '0210000001',
                'address' => 'Jl. Contoh Pengembangan No. 1',
                'city' => 'Jakarta',
                'province' => 'DKI Jakarta',
                'postal_code' => '10110',
                'contact_person' => 'Kontak Demo Satu',
                'institution_type' => 'PT',
                'status' => MitraStatus::Active,
                'cooperation_started_at' => now()->subYear()->toDateString(),
                'notes' => 'DATA PENGEMBANGAN - bukan data nyata.',
                'is_active' => true,
            ]
        );

        $mitraB = Mitra::updateOrCreate(
            ['code' => 'MTR-DEV-002'],
            [
                'name' => 'Mitra Demo Sejahtera (DEV)',
                'legal_name' => 'PT Mitra Demo Sejahtera (DEV)',
                'email' => 'mitra.demo2@example.test',
                'phone' => '0210000002',
                'address' => 'Jl. Contoh Pengembangan No. 2',
                'city' => 'Bandung',
                'province' => 'Jawa Barat',
                'postal_code' => '40111',
                'contact_person' => 'Kontak Demo Dua',
                'institution_type' => 'PT',
                'status' => MitraStatus::Active,
                'cooperation_started_at' => now()->subMonths(8)->toDateString(),
                'notes' => 'DATA PENGEMBANGAN - bukan data nyata.',
                'is_active' => true,
            ]
        );

        $tukA = Tuk::updateOrCreate(
            ['mitra_id' => $mitraA->id],
            [
                'code' => 'TUK-DEV-001',
                'name' => 'TUK Demo Nusantara (DEV)',
                'address' => 'Jl. Contoh Pengembangan No. 1',
                'city' => 'Jakarta',
                'province' => 'DKI Jakarta',
                'postal_code' => '10110',
                'phone' => '0210000011',
                'email' => 'tuk.demo1@example.test',
                'contact_person' => 'Pengelola TUK Demo Satu',
                'capacity' => 30,
                'facilities' => ['ruang_asesmen' => 2, 'komputer' => 15],
                'status' => TukStatus::Active,
                'is_active' => true,
            ]
        );

        Tuk::updateOrCreate(
            ['mitra_id' => $mitraB->id],
            [
                'code' => 'TUK-DEV-002',
                'name' => 'TUK Demo Sejahtera (DEV)',
                'address' => 'Jl. Contoh Pengembangan No. 2',
                'city' => 'Bandung',
                'province' => 'Jawa Barat',
                'postal_code' => '40111',
                'phone' => '0210000012',
                'email' => 'tuk.demo2@example.test',
                'contact_person' => 'Pengelola TUK Demo Dua',
                'capacity' => 20,
                'facilities' => ['ruang_asesmen' => 1, 'komputer' => 10],
                'status' => TukStatus::Active,
                'is_active' => true,
            ]
        );

        $scheme = Scheme::updateOrCreate(
            ['code' => 'SKM-DEV-001'],
            [
                'name' => 'Skema Demo Administrator Jaringan (DEV)',
                'type' => 'okupasi',
                'description' => 'Skema contoh untuk pengembangan Sprint 02.',
                'requirements' => 'Peserta memiliki pengalaman dasar administrasi jaringan.',
                'document_number' => 'DOK-DEV-001',
                'version' => '1.0',
                'status' => SchemeStatus::Active,
                'effective_from' => now()->subMonths(6)->toDateString(),
                'published_at' => now()->subMonths(6),
                'is_active' => true,
                'notes' => 'DATA PENGEMBANGAN - bukan data resmi LSP.',
            ]
        );

        $unit = CompetencyUnit::updateOrCreate(
            ['code' => 'UNIT-DEV-001'],
            [
                'scheme_id' => $scheme->id,
                'title' => 'Unit Demo: Instalasi Jaringan Lokal (DEV)',
                'description' => 'Unit kompetensi contoh untuk pengembangan.',
                'sort_order' => 1,
                'is_active' => true,
            ]
        );

        $element = CompetencyElement::updateOrCreate(
            ['code' => 'ELEM-DEV-001'],
            [
                'competency_unit_id' => $unit->id,
                'title' => 'Elemen Demo: Mempersiapkan Perangkat Jaringan (DEV)',
                'description' => 'Elemen kompetensi contoh.',
                'sort_order' => 1,
            ]
        );

        PerformanceCriterion::updateOrCreate(
            ['code' => 'KUK-DEV-001'],
            [
                'competency_element_id' => $element->id,
                'description' => 'KUK demo: perangkat jaringan diperiksa sesuai prosedur.',
                'sort_order' => 1,
            ]
        );

        AssessmentInstrument::updateOrCreate(
            ['code' => 'INS-DEV-001'],
            [
                'scheme_id' => $scheme->id,
                'competency_unit_id' => $unit->id,
                'competency_element_id' => $element->id,
                'title' => 'Instrumen Demo: Observasi Instalasi (DEV)',
                'type' => 'observation',
                'method' => 'observasi',
                'instructions' => 'Instrumen contoh untuk pengembangan.',
                'sort_order' => 1,
                'is_active' => true,
            ]
        );

        $assessor = Assessor::updateOrCreate(
            ['registration_number' => 'ASR-DEV-001'],
            [
                'mitra_id' => $mitraA->id,
                'tuk_id' => $tukA->id,
                'name' => 'Asesor Demo (DEV)',
                'email' => 'asesor.demo@example.test',
                'phone' => '0210000021',
                'certificate_number' => 'SERT-ASR-DEV-001',
                'certified_at' => now()->subYear()->toDateString(),
                'certificate_expires_at' => now()->addYears(2)->toDateString(),
                'status' => AssessorStatus::Active,
                'notes' => 'DATA PENGEMBANGAN - bukan data nyata.',
                'is_active' => true,
            ]
        );

        AssessorScheme::updateOrCreate(
            ['assessor_id' => $assessor->id, 'scheme_id' => $scheme->id],
            [
                'assigned_at' => now()->subMonths(3)->toDateString(),
                'is_active' => true,
            ]
        );
    }
}
