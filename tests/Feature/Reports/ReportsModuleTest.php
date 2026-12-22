<?php

namespace Tests\Feature\Reports;

use App\Enums\ApplicantProfileStatus;
use App\Enums\EntityStatus;
use App\Enums\FormStatus;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentRecordStatus;
use App\Models\AuditLog;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Registration\Models\Apl01Form;
use App\Modules\Reports\Filters\ReportFilter;
use App\Modules\Reports\Support\ReportCatalog;
use App\Support\Rbac\DataScope;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

class ReportsModuleTest extends ReportsTestCase
{
    private function assertStats(TestResponse $response, array $expected): void
    {
        $stats = $this->statsMap($response);

        foreach ($expected as $label => $value) {
            $this->assertArrayHasKey($label, $stats);
            $this->assertSame($value, $stats[$label], "Statistik {$label} tidak sesuai.");
        }
    }

    public function test_dashboard_cards_use_real_data_and_match_report_statistics(): void
    {
        $response = $this->actingAs($this->superadmin)
            ->get(route('admin.reports.dashboard', $this->range()))
            ->assertOk()
            ->assertSee('Dashboard Laporan dan Rekapitulasi')
            ->assertSee('DOKUMEN INTERNAL LSP KOMSINDO');

        $cards = collect((array) $response->viewData('cards'))->keyBy('key');

        $this->assertSame(
            [
                'applicants', 'registrations', 'apl01', 'apl02', 'mitras', 'tuks',
                'assessors', 'assessments', 'decisions', 'certificates', 'finance',
            ],
            $cards->keys()->all(),
        );
        $this->assertCount(11, $cards);

        $expectedPrimary = [
            'applicants' => ['Total Asesi', '3'],
            'registrations' => ['Total Pendaftaran', '4'],
            'apl01' => ['Total Formulir APL-01', '3'],
            'apl02' => ['Total Formulir APL-02', '2'],
            'mitras' => ['Total Mitra', '2'],
            'tuks' => ['Total TUK', '2'],
            'assessors' => ['Total Asesor', '2'],
            'assessments' => ['Total Asesmen', '2'],
            'decisions' => ['Keputusan Berlaku', '4'],
            'certificates' => ['Total Sertifikat', '2'],
            'finance' => ['Total Tagihan', 'Rp1.000.000'],
        ];

        foreach ($expectedPrimary as $key => [$label, $value]) {
            $card = $cards[$key];
            $stats = [];
            foreach ((array) $card['stats'] as $stat) {
                $stats[(string) $stat['label']] = (string) $stat['value'];
            }
            $this->assertArrayHasKey($label, $stats, "Kartu dashboard {$key} tidak memiliki statistik {$label}.");
            $this->assertSame($value, $stats[$label], "Kartu dashboard {$key} tidak sesuai data nyata.");
            $this->assertStringContainsString('/admin/reports/', (string) $card['url']);
        }
    }

    public function test_dashboard_card_visibility_follows_role_permissions(): void
    {
        $mitraCards = $this->actingAs($this->adminMitra)
            ->get(route('admin.reports.dashboard', $this->range()))
            ->assertOk();
        $mitraKeys = array_column((array) $mitraCards->viewData('cards'), 'key');
        $this->assertSame(
            ['applicants', 'registrations', 'apl01', 'apl02', 'mitras', 'tuks', 'assessments', 'certificates'],
            $mitraKeys,
        );
        $mitraCards->assertDontSee('Laporan Keuangan')->assertDontSee('Laporan Keputusan Sertifikasi');

        $tukCards = $this->actingAs($this->adminTuk)
            ->get(route('admin.reports.dashboard', $this->range()))
            ->assertOk();
        $this->assertCount(8, (array) $tukCards->viewData('cards'));

        $asesorCards = $this->actingAs($this->asesor1User)
            ->get(route('admin.reports.dashboard', $this->range()))
            ->assertOk();
        $asesor = collect((array) $asesorCards->viewData('cards'))->keyBy('key');
        $this->assertSame(['assessors', 'assessments'], $asesor->keys()->all());
        $this->assertCount(2, $asesor);

        $asesorStats = [];
        foreach ((array) $asesor['assessors']['stats'] as $stat) {
            $asesorStats[$stat['label']] = $stat['value'];
        }
        $this->assertSame('1', $asesorStats['Total Asesor']);
        $this->assertSame('1', $asesorStats['Total Penugasan']);
    }

    public function test_dashboard_ignores_report_specific_parameters_but_validates_period_and_scope(): void
    {
        $response = $this->actingAs($this->superadmin)
            ->get(route('admin.reports.dashboard', $this->range([
                'status' => 'nilai-tidak-valid',
                'report_type' => 'finance_payments',
                'search' => 'Asesi Satu',
                'sort' => 'name',
                'direction' => 'asc',
                'page' => 2,
                'per_page' => 5,
                'education' => 'S1',
                'occupation' => 'Teknisi',
            ])))
            ->assertOk();

        $cards = collect((array) $response->viewData('cards'))->keyBy('key');
        $applicantStats = [];
        foreach ((array) $cards['applicants']['stats'] as $stat) {
            $applicantStats[$stat['label']] = $stat['value'];
        }
        $this->assertSame('3', $applicantStats['Total Asesi']);
        $this->assertSame('2', $applicantStats['Profil Terverifikasi']);

        /** @var ReportFilter $filter */
        $filter = $response->viewData('filter');
        $this->assertNull($filter->status);
        $this->assertNull($filter->search);
        $this->assertNull($filter->reportTypeFilter);
        $this->assertSame(1, $filter->page);
        $this->assertSame(20, $filter->perPage);
        $this->assertSame([], $filter->extra);

        $this->actingAs($this->superadmin)
            ->getJson(route('admin.reports.dashboard', [
                'date_from' => $this->dateTo,
                'date_to' => $this->dateFrom,
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['date_to']);

        $this->actingAs($this->adminMitra)
            ->get(route('admin.reports.dashboard', $this->range(['mitra_id' => $this->mitra2->id])))
            ->assertForbidden();

        $this->assertSame(0, AuditLog::query()->count());
    }

    public function test_applicant_report_shows_real_statistics_masked_nik_filters_and_search(): void
    {
        $response = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('applicants', $this->range()))
            ->assertOk()
            ->assertSee('Laporan Asesi')
            ->assertSee('DOKUMEN INTERNAL LSP KOMSINDO')
            ->assertSee('************0001')
            ->assertDontSee('3201010101010001');

        $this->assertStats($response, [
            'Total Asesi' => '3',
            'Profil Terverifikasi' => '2',
            'Profil Lengkap' => '3',
            'Perlu Revisi' => '0',
        ]);

        $rows = $this->rawRows($response);
        $this->assertSame(['Asesi Empat', 'Asesi Dua', 'Asesi Satu'], array_column($rows, 'name'));
        $this->assertSame('************0004', $rows[0]['nik']);

        $search = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('applicants', $this->range(['search' => 'Asesi Empat'])))
            ->assertOk();
        $this->assertSame(['Asesi Empat'], array_column($this->rawRows($search), 'name'));

        $byNik = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('applicants', $this->range(['search' => '3201010101010002'])))
            ->assertOk();
        $nikRows = $this->rawRows($byNik);
        $this->assertSame(['Asesi Dua'], array_column($nikRows, 'name'));
        $this->assertSame('************0002', $nikRows[0]['nik']);
        $this->assertSame('************0002', $this->displayRows($byNik)[0]['nik']);

        $education = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('applicants', $this->range(['education' => 'S1'])))
            ->assertOk();
        $this->assertSame(['Asesi Empat'], array_column($this->rawRows($education), 'name'));

        $occupation = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('applicants', $this->range(['occupation' => 'teknisi'])))
            ->assertOk();
        $this->assertSame(['Asesi Satu'], array_column($this->rawRows($occupation), 'name'));

        $verified = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('applicants', $this->range(['status' => 'verified'])))
            ->assertOk();
        $this->assertStats($verified, ['Total Asesi' => '2', 'Profil Terverifikasi' => '2']);
        $this->assertCount(2, $this->rawRows($verified));

        $scheme = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('applicants', $this->range(['scheme_id' => $this->scheme2->id])))
            ->assertOk();
        $this->assertSame(['Asesi Dua'], array_column($this->rawRows($scheme), 'name'));

        $mitra = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('applicants', $this->range(['mitra_id' => $this->mitra1->id])))
            ->assertOk();
        $this->assertSame(['Asesi Empat', 'Asesi Satu'], array_column($this->rawRows($mitra), 'name'));

        $assessor = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('applicants', $this->range(['assessor_id' => $this->assessor1->id])))
            ->assertOk();
        $this->assertSame(['Asesi Satu'], array_column($this->rawRows($assessor), 'name'));

        $sorted = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('applicants', $this->range(['sort' => 'name', 'direction' => 'asc'])))
            ->assertOk();
        $this->assertSame(['Asesi Dua', 'Asesi Empat', 'Asesi Satu'], array_column($this->rawRows($sorted), 'name'));
    }

    public function test_registration_report_statistics_admin_status_and_filters(): void
    {
        $response = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('registrations', $this->range()))
            ->assertOk()
            ->assertSee('Laporan Pendaftaran Sertifikasi');

        $this->assertStats($response, [
            'Total Pendaftaran' => '4',
            'Terverifikasi' => '3',
            'Menunggu Verifikasi' => '1',
            'Ditolak' => '0',
        ]);

        $rows = $this->rawRows($response);
        $this->assertSame(['REG-004', 'REG-003', 'REG-002', 'REG-001'], array_column($rows, 'registration_number'));
        $this->assertSame('verified', $rows[0]['admin_status']);
        $this->assertSame('pending', array_values(array_filter($rows, static fn (array $row): bool => $row['registration_number'] === 'REG-003'))[0]['admin_status']);
        $this->assertSame('Terverifikasi', $this->displayRows($response)[0]['admin_status']);
        $this->assertSame('Skema Alfa', $rows[0]['scheme_name']);
        $this->assertSame('1.0', $rows[0]['scheme_version']);
        $this->assertSame('Mitra Alfa', $rows[0]['mitra_name']);
        $this->assertSame('TUK Alfa', $rows[0]['tuk_name']);

        $pending = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('registrations', $this->range(['admin_status' => 'pending'])))
            ->assertOk();
        $this->assertSame(['REG-003'], array_column($this->rawRows($pending), 'registration_number'));

        $adminVerified = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('registrations', $this->range(['admin_status' => 'verified'])))
            ->assertOk();
        $this->assertCount(3, $this->rawRows($adminVerified));

        $verified = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('registrations', $this->range(['status' => 'verified'])))
            ->assertOk();
        $this->assertStats($verified, ['Total Pendaftaran' => '3', 'Terverifikasi' => '3']);

        $search = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('registrations', $this->range(['search' => 'REG-002'])))
            ->assertOk();
        $this->assertSame(['REG-002'], array_column($this->rawRows($search), 'registration_number'));
        $this->assertSame('Asesi Dua', $this->rawRows($search)[0]['applicant_name']);

        $scheme = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('registrations', $this->range(['scheme_id' => $this->scheme2->id])))
            ->assertOk();
        $this->assertSame(['REG-002'], array_column($this->rawRows($scheme), 'registration_number'));

        $sorted = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('registrations', $this->range(['sort' => 'registration_number', 'direction' => 'asc'])))
            ->assertOk();
        $this->assertSame(['REG-001', 'REG-002', 'REG-003', 'REG-004'], array_column($this->rawRows($sorted), 'registration_number'));
    }

    public function test_apl01_report_counts_current_documents_and_handles_legacy_approved_status(): void
    {
        $response = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('apl01', $this->range()))
            ->assertOk()
            ->assertSee('Laporan APL-01');

        $this->assertStats($response, [
            'Total Formulir APL-01' => '3',
            'Terverifikasi' => '1',
            'Menunggu Verifikasi' => '1',
            'Perlu Revisi / Ditolak' => '0',
        ]);
        $this->assertEquals(['documents_count' => 1.0], $this->totalsMap($response));

        $rows = $this->rawRows($response);
        $this->assertSame(['APL01-003', 'APL01-002', 'APL01-001'], array_column($rows, 'form_number'));
        $apl001 = array_values(array_filter($rows, static fn (array $row): bool => $row['form_number'] === 'APL01-001'))[0];
        $this->assertSame(1, $apl001['documents_count']);
        $this->assertSame('verified', $apl001['status']);
        $this->assertSame('initial', $apl001['purpose']);

        $display = $this->displayRows($response);
        $apl003Display = array_values(array_filter($display, static fn (array $row): bool => $row['form_number'] === 'APL01-003'))[0];
        $this->assertSame('Sertifikasi Ulang', $apl003Display['purpose']);

        $this->make(Apl01Form::class, [
            'registration_id' => $this->reg4->id,
            'applicant_id' => $this->applicant4->id,
            'form_number' => 'APL01-APP',
            'purpose' => 'initial',
            'status' => FormStatus::Approved,
            'submitted_at' => $this->ts(1, 9),
            'created_at' => $this->ts(1),
            'updated_at' => $this->ts(1),
        ]);

        $legacy = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('apl01', $this->range()))
            ->assertOk();
        $this->assertStats($legacy, [
            'Total Formulir APL-01' => '4',
            'Terverifikasi' => '2',
            'Menunggu Verifikasi' => '1',
            'Perlu Revisi / Ditolak' => '0',
        ]);

        $filtered = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('apl01', $this->range(['status' => 'verified'])))
            ->assertOk();
        $this->assertSame(['approved', 'verified'], array_column($this->rawRows($filtered), 'status'));

        $this->actingAs($this->superadmin)
            ->getJson($this->reportUrl('apl01', $this->range(['status' => 'approved'])))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status']);

        $search = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('apl01', $this->range(['search' => 'APL01-002'])))
            ->assertOk();
        $this->assertSame(['APL01-002'], array_column($this->rawRows($search), 'form_number'));
    }

    public function test_apl02_report_shows_self_assessment_totals_note_and_filters(): void
    {
        $response = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('apl02', $this->range()))
            ->assertOk()
            ->assertSee('Laporan APL-02')
            ->assertSee('penilaian mandiri Asesi')
            ->assertSee('bukan hasil asesmen resmi atau keputusan kompetensi');

        $this->assertStats($response, [
            'Total Formulir APL-02' => '2',
            'Diterima Administratif' => '2',
            'Jawaban K (Mandiri)' => '3',
            'Jawaban BK (Mandiri)' => '2',
        ]);
        $totals = $this->totalsMap($response);
        $this->assertEquals(3.0, $totals['k_count']);
        $this->assertEquals(2.0, $totals['bk_count']);
        $this->assertEquals(1.0, $totals['unanswered_count']);

        $rows = $this->rawRows($response);
        $this->assertSame(['APL02-002', 'APL02-001'], array_column($rows, 'form_number'));
        $first = $rows[0];
        $this->assertSame(1, $first['k_count']);
        $this->assertSame(1, $first['bk_count']);
        $this->assertSame(0, $first['unanswered_count']);
        $second = $rows[1];
        $this->assertSame(2, $second['k_count']);
        $this->assertSame(1, $second['bk_count']);
        $this->assertSame(1, $second['unanswered_count']);

        $accepted = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('apl02', $this->range(['status' => 'accepted'])))
            ->assertOk();
        $this->assertCount(2, $this->rawRows($accepted));

        $submitted = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('apl02', $this->range(['status' => 'submitted'])))
            ->assertOk();
        $this->assertCount(0, $this->rawRows($submitted));
        $this->assertStats($submitted, ['Total Formulir APL-02' => '0']);

        $search = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('apl02', $this->range(['search' => 'APL02-001'])))
            ->assertOk();
        $this->assertSame(['APL02-001'], array_column($this->rawRows($search), 'form_number'));
    }

    public function test_mitra_report_aggregates_and_filters(): void
    {
        $response = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('mitras', $this->range()))
            ->assertOk()
            ->assertSee('Laporan Mitra');

        $this->assertStats($response, [
            'Total Mitra' => '2',
            'Mitra Aktif' => '1',
            'Menunggu Verifikasi' => '1',
            'Ditangguhkan / Nonaktif' => '0',
        ]);

        $totals = $this->totalsMap($response);
        $this->assertEquals(3.0, $totals['applicants_count']);
        $this->assertEquals(4.0, $totals['registrations_count']);
        $this->assertEquals(2.0, $totals['assessments_count']);
        $this->assertEquals(2.0, $totals['certificates_count']);

        $rows = $this->rawRows($response);
        $this->assertSame(['Mitra Alfa', 'Mitra Beta'], array_column($rows, 'name'));
        $this->assertSame(2, $rows[0]['applicants_count']);
        $this->assertSame(3, $rows[0]['registrations_count']);
        $this->assertSame(1, $rows[0]['assessments_count']);
        $this->assertSame(2, $rows[0]['certificates_count']);
        $this->assertSame(1, $rows[1]['applicants_count']);
        $this->assertSame(1, $rows[1]['registrations_count']);
        $this->assertSame(1, $rows[1]['assessments_count']);
        $this->assertSame(0, $rows[1]['certificates_count']);

        $active = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('mitras', $this->range(['status' => 'aktif'])))
            ->assertOk();
        $this->assertSame(['Mitra Alfa'], array_column($this->rawRows($active), 'name'));

        $search = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('mitras', $this->range(['search' => 'MTR-002'])))
            ->assertOk();
        $this->assertSame(['Mitra Beta'], array_column($this->rawRows($search), 'name'));

        $byScheme = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('mitras', $this->range(['scheme_id' => $this->scheme2->id])))
            ->assertOk();
        $this->assertSame(['Mitra Beta'], array_column($this->rawRows($byScheme), 'name'));

        $byMitra = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('mitras', $this->range(['mitra_id' => $this->mitra1->id])))
            ->assertOk();
        $this->assertSame(['Mitra Alfa'], array_column($this->rawRows($byMitra), 'name'));
    }

    public function test_tuk_report_aggregates_and_filters(): void
    {
        $response = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('tuks', $this->range()))
            ->assertOk()
            ->assertSee('Laporan TUK');

        $this->assertStats($response, [
            'Total TUK' => '2',
            'TUK Aktif' => '1',
            'Menunggu Verifikasi' => '1',
            'Total Kapasitas' => '70',
        ]);

        $totals = $this->totalsMap($response);
        $this->assertEquals(70.0, $totals['capacity']);
        $this->assertEquals(2.0, $totals['schedules_count']);
        $this->assertEquals(3.0, $totals['applicants_count']);
        $this->assertEquals(1.0, $totals['completed_assessments_count']);

        $rows = $this->rawRows($response);
        $this->assertSame(['TUK Alfa', 'TUK Beta'], array_column($rows, 'name'));
        $this->assertSame('Mitra Alfa', $rows[0]['mitra_name']);
        $this->assertSame('Bandung', $rows[0]['city']);
        $this->assertSame(1, $rows[0]['schedules_count']);
        $this->assertSame(2, $rows[0]['applicants_count']);
        $this->assertSame(1, $rows[0]['completed_assessments_count']);
        $this->assertSame(1, $rows[1]['schedules_count']);
        $this->assertSame(1, $rows[1]['applicants_count']);
        $this->assertSame(0, $rows[1]['completed_assessments_count']);

        $active = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('tuks', $this->range(['status' => 'aktif'])))
            ->assertOk();
        $this->assertSame(['TUK Alfa'], array_column($this->rawRows($active), 'name'));

        $search = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('tuks', $this->range(['search' => 'Bogor'])))
            ->assertOk();
        $this->assertSame(['TUK Beta'], array_column($this->rawRows($search), 'name'));

        $byScheme = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('tuks', $this->range(['scheme_id' => $this->scheme2->id])))
            ->assertOk();
        $this->assertSame(['TUK Beta'], array_column($this->rawRows($byScheme), 'name'));
    }

    public function test_assessor_report_statistics_assignment_filter_and_recommendation_note(): void
    {
        $response = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('assessors', $this->range()))
            ->assertOk()
            ->assertSee('Laporan Kinerja Asesor')
            ->assertSee('metodologi yang disetujui LSP');

        $this->assertStats($response, [
            'Total Asesor' => '2',
            'Asesor Aktif' => '2',
            'Total Penugasan' => '2',
            'Asesmen Selesai' => '1',
        ]);

        $rows = collect($this->rawRows($response))->keyBy('name');
        $this->assertSame(['Asesor Dua', 'Asesor Satu'], $rows->keys()->all());
        $satu = $rows['Asesor Satu'];
        $this->assertSame('Skema Alfa', $satu['schemes_mastered']);
        $this->assertSame(1, $satu['assignments_count']);
        $this->assertSame(1, $satu['completed_assessments_count']);
        $this->assertSame(0, $satu['in_progress_assessments_count']);
        $this->assertSame(0, $satu['cancelled_assignments_count']);
        $this->assertSame(1, $satu['competent_recommendations_count']);
        $this->assertSame(0, $satu['not_yet_competent_recommendations_count']);
        $dua = $rows['Asesor Dua'];
        $this->assertSame('Skema Beta', $dua['schemes_mastered']);
        $this->assertSame(1, $dua['assignments_count']);
        $this->assertSame(0, $dua['completed_assessments_count']);
        $this->assertSame(1, $dua['in_progress_assessments_count']);
        $this->assertSame(1, $dua['cancelled_assignments_count']);
        $this->assertSame(0, $dua['competent_recommendations_count']);
        $this->assertSame(1, $dua['not_yet_competent_recommendations_count']);

        $confirmed = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('assessors', $this->range(['assignment_status' => 'confirmed'])))
            ->assertOk();
        $this->assertSame(['Asesor Satu'], array_column($this->rawRows($confirmed), 'name'));
        $this->assertStats($confirmed, [
            'Total Asesor' => '1',
            'Total Penugasan' => '1',
            'Asesmen Selesai' => '1',
        ]);

        $cancelled = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('assessors', $this->range(['assignment_status' => 'cancelled'])))
            ->assertOk();
        $this->assertSame(['Asesor Dua'], array_column($this->rawRows($cancelled), 'name'));
        $this->assertStats($cancelled, [
            'Total Asesor' => '1',
            'Total Penugasan' => '1',
            'Asesmen Selesai' => '0',
        ]);

        $byScheme = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('assessors', $this->range(['scheme_id' => $this->scheme2->id])))
            ->assertOk();
        $this->assertSame(['Asesor Dua'], array_column($this->rawRows($byScheme), 'name'));

        $search = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('assessors', $this->range(['search' => 'ASR-001'])))
            ->assertOk();
        $this->assertSame(['Asesor Satu'], array_column($this->rawRows($search), 'name'));
    }

    public function test_assessment_report_keeps_result_and_recommendation_separate_from_official_decisions(): void
    {
        $response = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('assessments', $this->range()))
            ->assertOk()
            ->assertSee('Laporan Pelaksanaan dan Hasil Asesmen')
            ->assertSee('Rekomendasi Asesor')
            ->assertSee('bukan keputusan sertifikasi resmi')
            ->assertDontSee('KEP-001');

        $this->assertStats($response, [
            'Total Asesmen' => '2',
            'Asesmen Selesai' => '1',
            'Sedang Berjalan' => '1',
            'Dibatalkan / Ditutup' => '0',
        ]);

        $rows = collect($this->rawRows($response))->keyBy('execution_number');
        $this->assertSame(['ASE-002', 'ASE-001'], $rows->keys()->all());
        $this->assertSame('completed', $rows['ASE-001']['status']);
        $this->assertSame('reviewed', $rows['ASE-001']['result_status']);
        $this->assertSame('competent', $rows['ASE-001']['assessor_recommendation']);
        $this->assertSame('in_progress', $rows['ASE-002']['status']);
        $this->assertSame('submitted', $rows['ASE-002']['result_status']);
        $this->assertSame('not_yet_competent', $rows['ASE-002']['assessor_recommendation']);
        $this->assertArrayNotHasKey('decision_status', $rows['ASE-001']);

        $completed = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('assessments', $this->range(['status' => 'completed'])))
            ->assertOk();
        $this->assertSame(['ASE-001'], array_column($this->rawRows($completed), 'execution_number'));

        $resultFilter = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('assessments', $this->range(['result_status' => 'submitted'])))
            ->assertOk();
        $this->assertSame(['ASE-002'], array_column($this->rawRows($resultFilter), 'execution_number'));

        $recommendation = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('assessments', $this->range(['recommendation_status' => 'competent'])))
            ->assertOk();
        $this->assertSame(['ASE-001'], array_column($this->rawRows($recommendation), 'execution_number'));

        $search = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('assessments', $this->range(['search' => 'ASE-002'])))
            ->assertOk();
        $this->assertSame(['ASE-002'], array_column($this->rawRows($search), 'execution_number'));
    }

    public function test_decision_report_shows_only_current_and_counts_final_decisions(): void
    {
        $response = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('decisions', $this->range()))
            ->assertOk()
            ->assertSee('Laporan Keputusan Sertifikasi')
            ->assertSee('KEP-001')
            ->assertSee('KEP-002')
            ->assertSee('KEP-004')
            ->assertSee('bukan dokumen resmi BNSP', false)
            ->assertDontSee('KEP-000');

        $this->assertStats($response, [
            'Keputusan Berlaku' => '4',
            'Keputusan Final' => '3',
            'Final Kompeten' => '2',
            'Final Belum Kompeten' => '1',
        ]);

        $rows = $this->rawRows($response);
        $this->assertCount(4, $rows);
        $statuses = array_count_values(array_column($rows, 'decision_status'));
        $this->assertSame(2, $statuses['competent']);
        $this->assertSame(1, $statuses['not_yet_competent']);
        $this->assertSame(1, $statuses['draft']);
        $numbers = array_filter(array_column($rows, 'decision_number'));
        $this->assertNotContains('KEP-000', $numbers);

        $competent = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('decisions', $this->range(['status' => 'competent'])))
            ->assertOk();
        $this->assertSame(['KEP-001', 'KEP-004'], array_column($this->rawRows($competent), 'decision_number'));
        $this->assertStats($competent, [
            'Keputusan Berlaku' => '2',
            'Keputusan Final' => '2',
            'Final Kompeten' => '2',
            'Final Belum Kompeten' => '0',
        ]);

        $notYet = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('decisions', $this->range(['status' => 'not_yet_competent'])))
            ->assertOk();
        $this->assertSame(['KEP-002'], array_column($this->rawRows($notYet), 'decision_number'));

        $draft = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('decisions', $this->range(['status' => 'draft'])))
            ->assertOk();
        $this->assertStats($draft, [
            'Keputusan Berlaku' => '1',
            'Keputusan Final' => '0',
            'Final Kompeten' => '0',
            'Final Belum Kompeten' => '0',
        ]);
    }

    public function test_certificate_report_uses_actual_certificate_status_statistics(): void
    {
        $response = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('certificates', $this->range()))
            ->assertOk()
            ->assertSee('Laporan Sertifikat');

        $this->assertStats($response, [
            'Total Sertifikat' => '2',
            'Diterbitkan' => '0',
            'Aktif' => '1',
            'Kedaluwarsa' => '1',
            'Dicabut' => '0',
        ]);

        $rows = $this->rawRows($response);
        $this->assertSame(['CERT-001', 'CERT-002'], array_column($rows, 'certificate_number'));
        $this->assertSame(['active', 'expired'], array_column($rows, 'status'));
        $this->assertSame(['competent', 'competent'], array_column($rows, 'decision_status'));

        $active = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('certificates', $this->range(['status' => 'active'])))
            ->assertOk();
        $this->assertSame(['CERT-001'], array_column($this->rawRows($active), 'certificate_number'));

        $issued = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('certificates', $this->range(['status' => 'issued'])))
            ->assertOk();
        $this->assertCount(0, $this->rawRows($issued));

        $search = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('certificates', $this->range(['search' => 'CERT-002'])))
            ->assertOk();
        $this->assertSame(['CERT-002'], array_column($this->rawRows($search), 'certificate_number'));
    }

    public function test_finance_recap_uses_real_aggregates_and_excludes_cancelled_and_pending_revenue(): void
    {
        $response = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('finance', $this->range()))
            ->assertOk()
            ->assertSee('Laporan Keuangan')
            ->assertSee('invoice dibatalkan tidak dihitung sebagai pendapatan');

        $this->assertStats($response, [
            'Total Tagihan' => 'Rp1.000.000',
            'Penerimaan Terverifikasi' => 'Rp400.000',
            'Menunggu Verifikasi' => 'Rp500.000',
            'Dikembalikan (Refund)' => 'Rp0',
            'Sisa Tagihan' => 'Rp600.000',
            'Invoice Jatuh Tempo' => '0',
        ]);
        $this->assertSame('1 invoice aktif', $response->viewData('stats')[0]['sub']);
        $this->assertSame([], $this->totalsMap($response));

        $rows = $this->rawRows($response);
        $this->assertCount(16, $rows);
        $byLabel = [];
        foreach ($rows as $row) {
            $byLabel[$row['status_label']] = $row;
        }

        $this->assertSame(1, $byLabel['Total Tagihan (Tanpa Invoice Dibatalkan)']['count']);
        $this->assertEquals(1000000.0, $byLabel['Total Tagihan (Tanpa Invoice Dibatalkan)']['amount']);
        $this->assertSame(1, $byLabel['Invoice '.InvoiceStatus::Issued->label()]['count']);
        $this->assertEquals(1000000.0, $byLabel['Invoice '.InvoiceStatus::Issued->label()]['amount']);
        $this->assertSame(1, $byLabel['Invoice '.InvoiceStatus::Cancelled->label().' (tidak dihitung tagihan)']['count']);
        $this->assertEquals(750000.0, $byLabel['Invoice '.InvoiceStatus::Cancelled->label().' (tidak dihitung tagihan)']['amount']);
        $this->assertSame(1, $byLabel['Penerimaan Terverifikasi (Hanya Status Verified)']['count']);
        $this->assertEquals(400000.0, $byLabel['Penerimaan Terverifikasi (Hanya Status Verified)']['amount']);
        $this->assertSame(2, $byLabel['Pembayaran '.PaymentRecordStatus::Pending->label().' (bukan penerimaan)']['count']);
        $this->assertEquals(500000.0, $byLabel['Pembayaran '.PaymentRecordStatus::Pending->label().' (bukan penerimaan)']['amount']);
        $this->assertSame(1, $byLabel['Pembayaran '.PaymentRecordStatus::Rejected->label().' (bukan penerimaan)']['count']);
        $this->assertEquals(100000.0, $byLabel['Pembayaran '.PaymentRecordStatus::Rejected->label().' (bukan penerimaan)']['amount']);
    }

    public function test_finance_invoice_report_excludes_cancelled_invoice_from_totals_and_filters(): void
    {
        $response = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('finance_invoices', $this->range()))
            ->assertOk()
            ->assertSee('Laporan Invoice');

        $this->assertStats($response, [
            'Total Invoice' => '2',
            'Total Tagihan' => 'Rp1.000.000',
            'Dibayar Terverifikasi' => 'Rp400.000',
            'Sisa Tagihan' => 'Rp600.000',
        ]);
        $totals = $this->totalsMap($response);
        $this->assertEquals(1000000.0, $totals['total_amount']);
        $this->assertEquals(400000.0, $totals['paid_amount']);
        $this->assertEquals(600000.0, $totals['outstanding_amount']);

        $rows = collect($this->rawRows($response))->keyBy('invoice_number');
        $this->assertSame(['INV-002', 'INV-001'], $rows->keys()->all());
        $this->assertSame('cancelled', $rows['INV-002']['invoice_status']);
        $this->assertEquals(0.0, $rows['INV-002']['outstanding_amount']);
        $this->assertSame('issued', $rows['INV-001']['invoice_status']);
        $this->assertEquals(1000000.0, $rows['INV-001']['total_amount']);
        $this->assertEquals(400000.0, $rows['INV-001']['paid_amount']);
        $this->assertEquals(600000.0, $rows['INV-001']['outstanding_amount']);

        $cancelled = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('finance_invoices', $this->range(['status' => 'cancelled'])))
            ->assertOk();
        $this->assertStats($cancelled, [
            'Total Invoice' => '1',
            'Total Tagihan' => 'Rp0',
            'Dibayar Terverifikasi' => 'Rp0',
            'Sisa Tagihan' => 'Rp0',
        ]);
        $cancelledTotals = $this->totalsMap($cancelled);
        $this->assertEquals(0.0, $cancelledTotals['total_amount']);
        $this->assertEquals(0.0, $cancelledTotals['paid_amount']);
        $this->assertEquals(0.0, $cancelledTotals['outstanding_amount']);

        $issued = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('finance_invoices', $this->range(['status' => 'issued'])))
            ->assertOk();
        $this->assertSame(['INV-001'], array_column($this->rawRows($issued), 'invoice_number'));
        $this->assertStats($issued, [
            'Total Invoice' => '1',
            'Total Tagihan' => 'Rp1.000.000',
            'Dibayar Terverifikasi' => 'Rp400.000',
            'Sisa Tagihan' => 'Rp600.000',
        ]);

        $search = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('finance_invoices', $this->range(['search' => 'INV-002'])))
            ->assertOk();
        $this->assertSame(['INV-002'], array_column($this->rawRows($search), 'invoice_number'));
    }

    public function test_finance_payment_report_counts_only_verified_payments_as_revenue(): void
    {
        $response = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('finance_payments', $this->range()))
            ->assertOk()
            ->assertSee('Laporan Pembayaran');

        $this->assertStats($response, [
            'Total Pembayaran' => '4',
            'Penerimaan Terverifikasi' => 'Rp400.000',
            'Menunggu Verifikasi' => 'Rp500.000',
            'Tidak Menjadi Penerimaan' => 'Rp100.000',
        ]);
        $this->assertEquals(['amount' => 400000.0], $this->totalsMap($response));

        $rows = collect($this->rawRows($response))->keyBy('payment_number');
        $this->assertSame(['PAY-004', 'PAY-003', 'PAY-002', 'PAY-001'], $rows->keys()->all());
        $this->assertSame('verified', $rows['PAY-001']['payment_status']);
        $this->assertSame(PaymentMethod::BankTransfer->label(), $rows['PAY-001']['payment_method']);
        $this->assertSame('Admin LSP', $rows['PAY-001']['verifier_name']);
        $this->assertEquals(400000.0, $rows['PAY-001']['amount']);
        $this->assertSame('pending', $rows['PAY-002']['payment_status']);
        $this->assertSame('rejected', $rows['PAY-003']['payment_status']);
        $this->assertSame('pending', $rows['PAY-004']['payment_status']);

        $verified = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('finance_payments', $this->range(['status' => 'verified'])))
            ->assertOk();
        $this->assertSame(['PAY-001'], array_column($this->rawRows($verified), 'payment_number'));
        $this->assertEquals(['amount' => 400000.0], $this->totalsMap($verified));
        $this->assertStats($verified, [
            'Total Pembayaran' => '1',
            'Penerimaan Terverifikasi' => 'Rp400.000',
            'Menunggu Verifikasi' => 'Rp0',
            'Tidak Menjadi Penerimaan' => 'Rp0',
        ]);

        $pending = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('finance_payments', $this->range(['status' => 'pending'])))
            ->assertOk();
        $this->assertSame(['PAY-004', 'PAY-002'], array_column($this->rawRows($pending), 'payment_number'));
        $this->assertStats($pending, [
            'Total Pembayaran' => '2',
            'Penerimaan Terverifikasi' => 'Rp0',
            'Menunggu Verifikasi' => 'Rp500.000',
            'Tidak Menjadi Penerimaan' => 'Rp0',
        ]);
        $this->assertEquals(['amount' => 0.0], $this->totalsMap($pending));

        $rejected = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('finance_payments', $this->range(['status' => 'rejected'])))
            ->assertOk();
        $this->assertSame(['PAY-003'], array_column($this->rawRows($rejected), 'payment_number'));
        $this->assertStats($rejected, [
            'Total Pembayaran' => '1',
            'Penerimaan Terverifikasi' => 'Rp0',
            'Menunggu Verifikasi' => 'Rp0',
            'Tidak Menjadi Penerimaan' => 'Rp100.000',
        ]);
        $this->assertEquals(['amount' => 0.0], $this->totalsMap($rejected));

        $search = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('finance_payments', $this->range(['search' => 'PAY-002'])))
            ->assertOk();
        $this->assertSame(['PAY-002'], array_column($this->rawRows($search), 'payment_number'));
    }

    public function test_finance_report_type_tabs_and_validation(): void
    {
        $invoiceTab = $this->actingAs($this->superadmin)
            ->get(route('admin.reports.finance.index', $this->range(['report_type' => 'finance_invoices'])))
            ->assertOk()
            ->assertSee('Laporan Invoice');
        $this->assertSame('finance_invoices', $invoiceTab->viewData('reportKey'));
        $this->assertStats($invoiceTab, ['Total Invoice' => '2']);

        $paymentTab = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('finance', $this->range(['report_type' => 'finance_payments'])))
            ->assertOk()
            ->assertSee('Laporan Pembayaran');
        $this->assertSame('finance_payments', $paymentTab->viewData('reportKey'));
        $this->assertStats($paymentTab, ['Total Pembayaran' => '4']);

        $this->actingAs($this->superadmin)
            ->getJson($this->reportUrl('finance', $this->range(['report_type' => 'applicants'])))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['report_type']);

        $this->actingAs($this->superadmin)
            ->getJson($this->reportUrl('applicants', $this->range(['report_type' => 'finance'])))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['report_type']);

        $this->actingAs($this->superadmin)
            ->getJson($this->reportUrl('applicants', $this->range(['report_type' => 'bogus'])))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['report_type']);

        $sameType = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('applicants', $this->range(['report_type' => 'applicants'])))
            ->assertOk();
        $this->assertSame('applicants', $sameType->viewData('reportKey'));
    }

    public function test_date_period_rules_single_sided_year_month_override_and_boundaries(): void
    {
        $fromOnly = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('applicants', ['date_from' => $this->dateFrom]))
            ->assertOk();
        /** @var ReportFilter $filter */
        $filter = $fromOnly->viewData('filter');
        $this->assertSame($this->dateFrom, $filter->fromDate());
        $this->assertSame($this->dateTo, $filter->toDate());
        $this->assertSame('3', $this->statsMap($fromOnly)['Total Asesi']);

        $toOnly = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('applicants', ['date_to' => $this->dateFrom]))
            ->assertOk();
        $filter = $toOnly->viewData('filter');
        $expectedFrom = CarbonImmutable::parse($this->dateFrom, 'Asia/Jakarta')->startOfYear()->toDateString();
        $this->assertSame($expectedFrom, $filter->fromDate());
        $this->assertSame($this->dateFrom, $filter->toDate());

        $override = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('applicants', $this->range(['year' => 2000, 'month' => 1])))
            ->assertOk();
        $filter = $override->viewData('filter');
        $this->assertSame($this->dateFrom, $filter->fromDate());
        $this->assertSame($this->dateTo, $filter->toDate());
        $this->assertNull($filter->year);
        $this->assertNull($filter->month);
        $this->assertSame('3', $this->statsMap($override)['Total Asesi']);

        $oldDate = $this->today->subDays(400);
        $oldYear = $oldDate->year;
        $oldMonth = $oldDate->month;

        $yearly = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('applicants', ['year' => $oldYear]))
            ->assertOk();
        $filter = $yearly->viewData('filter');
        $this->assertSame($oldYear.'-01-01', $filter->fromDate());
        $this->assertSame($oldYear.'-12-31', $filter->toDate());
        $this->assertSame(['Asesi Lama'], array_column($this->rawRows($yearly), 'name'));

        $monthly = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('applicants', ['year' => $oldYear, 'month' => $oldMonth]))
            ->assertOk();
        $filter = $monthly->viewData('filter');
        $monthStart = CarbonImmutable::create($oldYear, $oldMonth, 1, 0, 0, 0, 'Asia/Jakarta');
        $this->assertSame($monthStart->toDateString(), $filter->fromDate());
        $this->assertSame($monthStart->endOfMonth()->toDateString(), $filter->toDate());
        $this->assertSame(['Asesi Lama'], array_column($this->rawRows($monthly), 'name'));

        $default = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('applicants'))
            ->assertOk();
        $filter = $default->viewData('filter');
        $this->assertSame($this->today->year.'-01-01', $filter->fromDate());
        $this->assertSame($this->today->year.'-12-31', $filter->toDate());

        $maxRangeOk = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('applicants', [
                'date_from' => $this->today->subDays(365)->toDateString(),
                'date_to' => $this->dateTo,
            ]))
            ->assertOk();
        $this->assertSame(366, $maxRangeOk->viewData('filter')->rangeDays());

        $this->actingAs($this->superadmin)
            ->getJson($this->reportUrl('applicants', [
                'date_from' => $this->today->subDays(366)->toDateString(),
                'date_to' => $this->dateTo,
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['date_to']);

        $this->actingAs($this->superadmin)
            ->getJson($this->reportUrl('applicants', [
                'date_from' => $this->dateTo,
                'date_to' => $this->dateFrom,
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['date_to']);
    }

    public function test_filter_validation_rejects_invalid_parameters(): void
    {
        $cases = [
            [['date_from' => '21-12-2026'], 'date_from'],
            [['year' => 1999], 'year'],
            [['year' => 2101], 'year'],
            [['month' => 0], 'month'],
            [['month' => 13], 'month'],
            [['per_page' => 4], 'per_page'],
            [['per_page' => 101], 'per_page'],
            [['page' => 0], 'page'],
            [['direction' => 'sideways'], 'direction'],
            [['status' => 'status-tidak-ada'], 'status'],
            [['sort' => 'email'], 'sort'],
            [['education' => 'PhD'], 'education'],
            [['occupation' => str_repeat('a', 101)], 'occupation'],
            [['mitra_id' => 'abc'], 'mitra_id'],
        ];

        foreach ($cases as [$query, $errorKey]) {
            $this->actingAs($this->superadmin)
                ->getJson($this->reportUrl('applicants', $this->range($query)))
                ->assertStatus(422)
                ->assertJsonValidationErrors([$errorKey]);
        }

        $this->actingAs($this->superadmin)
            ->getJson($this->reportUrl('finance', $this->range(['status' => 'verified'])))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status']);
    }

    public function test_pagination_preserves_filters_and_statistics_use_full_filtered_dataset(): void
    {
        foreach ([0, 1, 2, 3] as $index) {
            $this->make(Applicant::class, [
                'applicant_number' => 'APP-01'.$index,
                'nik' => '320101010101010'.$index,
                'name' => 'Asesi Tambahan '.$index,
                'email' => 'tambahan'.$index.'@example.test',
                'phone' => '0812000001'.$index,
                'education_level' => 'SMA',
                'occupation' => 'Teknisi',
                'status' => EntityStatus::Active,
                'profile_status' => ApplicantProfileStatus::Verified,
                'is_active' => true,
                'created_at' => $this->ts($index, 8),
                'updated_at' => $this->ts($index, 8),
            ]);
        }

        $query = ['status' => 'verified', 'per_page' => 5];
        $page1 = $this->actingAs($this->superadmin)
            ->get($this->reportUrl('applicants', $this->range($query)))
            ->assertOk();

        $this->assertStats($page1, [
            'Total Asesi' => '6',
            'Profil Terverifikasi' => '6',
            'Perlu Revisi' => '0',
        ]);

        $paginator = $page1->viewData('rows');
        $this->assertSame(6, $paginator->total());
        $this->assertSame(5, $paginator->perPage());
        $this->assertSame(2, $paginator->lastPage());
        $this->assertCount(5, $paginator->items());

        $page2Url = $paginator->url(2);
        $this->assertStringContainsString('status=verified', $page2Url);
        $this->assertStringContainsString('per_page=5', $page2Url);
        $this->assertStringContainsString('date_from='.$this->dateFrom, $page2Url);
        $this->assertStringContainsString('date_to='.$this->dateTo, $page2Url);
        $this->assertStringContainsString('page=2', $page2Url);

        $page2 = $this->actingAs($this->superadmin)
            ->get($page2Url)
            ->assertOk();
        $this->assertCount(1, $this->rawRows($page2));
        $this->assertSame('6', $this->statsMap($page2)['Total Asesi']);
    }

    public function test_report_queries_eager_load_relations_without_n_plus_one(): void
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        try {
            $this->actingAs($this->superadmin)
                ->get($this->reportUrl('registrations', $this->range()))
                ->assertOk();
        } finally {
            $queries = collect(DB::getQueryLog())->pluck('query')->all();
            DB::disableQueryLog();
        }

        $singleRelationQueries = array_values(array_filter(
            $queries,
            static fn (string $sql): bool => preg_match('/where "(applicants|schemes|scheme_versions|mitras|tuks|apl01_forms|apl02_forms)"\."id" = \?/i', $sql) === 1,
        ));
        $this->assertSame([], $singleRelationQueries);

        $this->assertTrue(collect($queries)->contains(
            static fn (string $sql): bool => str_contains($sql, 'from "applicants" where "applicants"."id" in'),
        ));
        $this->assertTrue(collect($queries)->contains(
            static fn (string $sql): bool => str_contains($sql, 'from "schemes" where "schemes"."id" in'),
        ));
        $this->assertTrue(collect($queries)->contains(
            static fn (string $sql): bool => str_contains($sql, 'from "apl01_forms" where "apl01_forms"."registration_id" in'),
        ));
    }

    public function test_page_open_is_audited_without_search_term_or_identities(): void
    {
        $secretSearch = 'ZZ-Cari-Unik-999';

        $this->actingAs($this->superadmin)
            ->get($this->reportUrl('applicants', $this->range(['search' => $secretSearch])))
            ->assertOk();

        $this->assertSame(1, AuditLog::query()->count());
        $log = AuditLog::query()->firstOrFail();
        $this->assertSame('report.open', $log->action);
        $this->assertSame('report', $log->entity_type);
        $this->assertNull($log->entity_id);
        $this->assertSame($this->superadmin->id, $log->user_id);
        $this->assertSame('Superadmin LSP', $log->actor_name);
        $this->assertNull($log->old_values);

        $meta = (array) $log->new_values;
        $this->assertSame('applicants', $meta['report_key']);
        $this->assertSame('asesi', $meta['report_slug']);
        $this->assertSame($this->dateFrom, $meta['from']);
        $this->assertSame($this->dateTo, $meta['to']);
        $this->assertTrue($meta['filters']['search_applied']);
        $this->assertEquals(['scheme_id' => null, 'mitra_id' => null, 'tuk_id' => null, 'assessor_id' => null, 'status' => null, 'report_type' => null, 'extra' => [], 'search_applied' => true, 'sort' => 'created_at', 'direction' => 'desc', 'page' => 1, 'per_page' => 20], $meta['filters']);

        $encoded = (string) json_encode($log->new_values);
        $this->assertStringNotContainsString($secretSearch, $encoded);
        $this->assertStringNotContainsString($secretSearch, (string) $log->summary);

        $this->actingAs($this->superadmin)
            ->get($this->reportUrl('applicants', $this->range(['search' => '3201010101010002'])))
            ->assertOk();
        $logs = AuditLog::query()->where('action', 'report.open')->orderBy('id')->get();
        $this->assertCount(2, $logs);
        $this->assertTrue($logs[1]->new_values['filters']['search_applied']);
        $secondEncoded = (string) json_encode($logs[1]->new_values);
        $this->assertStringNotContainsString('3201010101010002', $secondEncoded);
        $this->assertStringNotContainsString('Asesi Dua', $secondEncoded);

        $this->actingAs($this->asesiUser)
            ->get($this->reportUrl('applicants', $this->range()))
            ->assertForbidden();
        $this->assertSame(2, AuditLog::query()->where('action', 'report.open')->count());
    }
}
