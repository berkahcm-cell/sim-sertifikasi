<?php

namespace Tests\Feature\Reports;

use App\Enums\ApplicantProfileStatus;
use App\Enums\EntityStatus;
use App\Models\AuditLog;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Reports\Exports\ReportExportSupport;
use App\Modules\Reports\Filters\ReportFilterService;
use App\Modules\Reports\Services\ReportService;
use App\Modules\Reports\Support\ReportCatalog;
use App\Modules\Reports\Support\ReportFormatter;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Testing\TestResponse;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

class ReportsExportTest extends ReportsTestCase
{
    private const PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M/wHwAF/gL+X8X5QwAAAABJRU5ErkJggg==';

    private function assertPrivateDownload(
        TestResponse $response,
        string $mime,
        string $slug,
        string $format,
        string $content,
    ): void {
        $response->assertOk();
        $headers = $response->baseResponse->headers;

        $this->assertStringContainsString($mime, (string) $headers->get('Content-Type'));

        $pattern = '/^attachment; filename="laporan-'
            .preg_quote($slug, '/').'-'
            .preg_quote($this->dateFrom.'-'.$this->dateTo, '/')
            .'-\d{8}-\d{6}\.'.preg_quote($format, '/').'"$/';
        $this->assertMatchesRegularExpression($pattern, (string) $headers->get('Content-Disposition'));

        $cacheControl = (string) $headers->get('Cache-Control');
        $this->assertStringContainsString('private', $cacheControl);
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertSame('no-cache', $headers->get('Pragma'));
        $this->assertSame('nosniff', $headers->get('X-Content-Type-Options'));
        $this->assertSame((string) strlen($content), $headers->get('Content-Length'));
        $this->assertSame($content, (string) $response->getContent());
    }

    /**
     * @return list<list<string|null>>
     */
    private function csvRows(string $content): array
    {
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $body = substr($content, 3);
        $handle = fopen('php://temp', 'r+');
        $this->assertIsResource($handle);
        fwrite($handle, $body);
        rewind($handle);
        $rows = [];

        while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
            $rows[] = $row;
        }

        fclose($handle);

        return $rows;
    }

    private function loadXlsx(string $content): Spreadsheet
    {
        $tmp = tempnam(sys_get_temp_dir(), 'report_xlsx_test_');
        $this->assertIsString($tmp);
        file_put_contents($tmp, $content);

        try {
            return IOFactory::load($tmp);
        } finally {
            if (is_file($tmp)) {
                @unlink($tmp);
            }
        }
    }

    /**
     * @return array<string, string>
     */
    private function sheetMap(Spreadsheet $spreadsheet, int $sheetIndex): array
    {
        $sheet = $spreadsheet->getSheet($sheetIndex);
        $map = [];

        for ($row = 1; $row <= $sheet->getHighestDataRow(); $row++) {
            $key = trim((string) $sheet->getCell('A'.$row)->getValue());
            if ($key !== '') {
                $map[$key] = trim((string) $sheet->getCell('B'.$row)->getValue());
            }
        }

        return $map;
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    private function buildExportData(string $key, array $query, $user): array
    {
        $request = Request::create('/admin/reports/'.$key.'/export', 'GET', $query);
        $filters = app(ReportFilterService::class);
        $filter = $filters->fromRequest($request, $key, $user);
        $selected = $filters->exportColumns($request, $key);
        $data = app(ReportService::class)->exportData($user, $key, $filter, ReportCatalog::get($key), $selected);
        $data['generated_at'] = CarbonImmutable::parse('2026-12-21 13:45:00', 'Asia/Jakarta');
        $data['generated_by'] = $user->name;

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function renderPdfView(array $data): string
    {
        return view('reports.pdf', array_merge($data, [
            'generatedAtLabel' => ReportFormatter::datetime($data['generated_at']),
            'generatedByLabel' => $data['generated_by'],
            'organization' => ReportExportSupport::organization(),
            'logoDataUri' => ReportExportSupport::logoDataUri(),
            'internalLabel' => ReportExportSupport::internalLabel(),
        ]))->render();
    }

    private function createLogoFile(): string
    {
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'report_logo_'.uniqid('', true).'.png';
        file_put_contents($path, base64_decode(self::PNG_BASE64, true));

        return $path;
    }

    public function test_csv_export_has_bom_raw_values_totals_private_headers_and_internal_label(): void
    {
        $response = $this->actingAs($this->superadmin)
            ->get($this->exportUrl('finance_invoices', $this->range(['format' => 'csv'])))
            ->assertOk();

        $content = (string) $response->getContent();
        $this->assertPrivateDownload($response, 'text/csv', 'keuangan-invoice', 'csv', $content);

        $rows = $this->csvRows($content);
        $this->assertSame([
            'Nomor Invoice',
            'Nama Asesi',
            'Nomor Registrasi',
            'Skema',
            'Tanggal Invoice',
            'Jatuh Tempo',
            'Total Invoice',
            'Total Dibayar (Terverifikasi)',
            'Sisa Tagihan',
            'Status Invoice',
        ], $rows[0]);
        $this->assertCount(5, $rows);
        $this->assertSame('INV-002', $rows[1][0]);
        $this->assertSame('Asesi Dua', $rows[1][1]);
        $this->assertSame($this->date(2), $rows[1][4]);
        $this->assertSame('750000.00', $rows[1][6]);
        $this->assertSame('0.00', $rows[1][7]);
        $this->assertSame('0.00', $rows[1][8]);
        $this->assertSame('cancelled', $rows[1][9]);

        $this->assertSame('INV-001', $rows[2][0]);
        $this->assertSame('1000000.00', $rows[2][6]);
        $this->assertSame('400000.00', $rows[2][7]);
        $this->assertSame('600000.00', $rows[2][8]);
        $this->assertSame('issued', $rows[2][9]);

        // Baris total mengecualikan invoice dibatalkan.
        $this->assertSame('TOTAL', $rows[3][0]);
        $this->assertSame('', $rows[3][1]);
        $this->assertSame('1000000.00', $rows[3][6]);
        $this->assertSame('400000.00', $rows[3][7]);
        $this->assertSame('600000.00', $rows[3][8]);
        $this->assertSame('', $rows[3][9]);

        $this->assertSame(['DOKUMEN INTERNAL LSP KOMSINDO'], $rows[4]);
    }

    public function test_csv_formula_injection_is_neutralized_and_edge_cases_are_safe(): void
    {
        $this->assertSame("'=SUM(A1:A2)", ReportExportSupport::csvSafe('=SUM(A1:A2)'));
        $this->assertSame("'+1+2", ReportExportSupport::csvSafe('+1+2'));
        $this->assertSame("'-10", ReportExportSupport::csvSafe('-10'));
        $this->assertSame("'@SUM", ReportExportSupport::csvSafe('@SUM'));
        $this->assertSame("'\t=1", ReportExportSupport::csvSafe("\t=1"));
        $this->assertSame("'\r=1", ReportExportSupport::csvSafe("\r=1"));
        $this->assertSame("'  =1", ReportExportSupport::csvSafe('  =1'));
        $this->assertSame('safe', ReportExportSupport::csvSafe('safe'));
        $this->assertSame('a-b', ReportExportSupport::csvSafe('a-b'));
        $this->assertSame(12, ReportExportSupport::csvSafe(12));
        $this->assertSame(12.5, ReportExportSupport::csvSafe(12.5));
        $this->assertSame('', ReportExportSupport::csvSafe(null));
        $this->assertSame('', ReportExportSupport::csvSafe(''));
        $this->assertSame('1', ReportExportSupport::csvSafe(true));
        $this->assertSame('0', ReportExportSupport::csvSafe(false));
        $this->assertSame('abc', ReportExportSupport::spreadsheetString("a\x01b\x0Bc"));

        $this->make(Applicant::class, [
            'applicant_number' => 'APP-XSS',
            'nik' => '3201010101019999',
            'name' => '=1+1',
            'email' => 'xss@example.test',
            'phone' => '081200009999',
            'education_level' => 'SMA',
            'occupation' => 'Tester',
            'status' => EntityStatus::Active,
            'profile_status' => ApplicantProfileStatus::Verified,
            'is_active' => true,
            'created_at' => $this->ts(0, 8),
            'updated_at' => $this->ts(0, 8),
        ]);

        $csv = $this->actingAs($this->superadmin)
            ->get($this->exportUrl('applicants', $this->range(['format' => 'csv', 'search' => '=1+1'])))
            ->assertOk();
        $rows = $this->csvRows((string) $csv->getContent());
        $this->assertCount(3, $rows);
        $this->assertSame("'=1+1", $rows[1][1]);

        $xlsxResponse = $this->actingAs($this->superadmin)
            ->get($this->exportUrl('applicants', $this->range(['format' => 'xlsx', 'search' => '=1+1'])))
            ->assertOk();
        $spreadsheet = $this->loadXlsx((string) $xlsxResponse->getContent());
        $sheet = $spreadsheet->getSheet(0);
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('B2')->getDataType());
        $this->assertSame('=1+1', $sheet->getCell('B2')->getValue());
        $this->assertStringStartsWith('=', (string) $sheet->getCell('B2')->getValue());
        $spreadsheet->disconnectWorksheets();
    }

    public function test_xlsx_export_has_data_and_summary_sheets_formats_freeze_filter_totals_and_internal_label(): void
    {
        config()->set('sim_serti.reports.organization_name', 'LSP Komsindo Uji');
        config()->set('sim_serti.reports.organization_address', 'Jl. Uji No. 1');
        config()->set('sim_serti.reports.organization_contact', 'kontak@uji.test');

        $response = $this->actingAs($this->superadmin)
            ->get($this->exportUrl('finance_invoices', $this->range(['format' => 'xlsx'])))
            ->assertOk();
        $content = (string) $response->getContent();
        $this->assertPrivateDownload(
            $response,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'keuangan-invoice',
            'xlsx',
            $content,
        );

        $spreadsheet = $this->loadXlsx($content);
        $this->assertSame(2, $spreadsheet->getSheetCount());
        $this->assertSame('Laporan', $spreadsheet->getSheet(0)->getTitle());
        $this->assertSame('Ringkasan', $spreadsheet->getSheet(1)->getTitle());
        $this->assertSame(0, $spreadsheet->getActiveSheetIndex());

        $sheet = $spreadsheet->getSheet(0);
        $this->assertSame('Nomor Invoice', $sheet->getCell('A1')->getValue());
        $this->assertSame('Status Invoice', $sheet->getCell('J1')->getValue());
        $this->assertTrue($sheet->getStyle('A1')->getFont()->getBold());
        $this->assertSame('A2', $sheet->getFreezePane());
        $this->assertSame('A1:J3', $sheet->getAutoFilter()->getRange());

        $this->assertSame('INV-002', $sheet->getCell('A2')->getValue());
        $this->assertSame('cancelled', $sheet->getCell('J2')->getValue());
        $this->assertEquals(750000.0, (float) $sheet->getCell('G2')->getValue());
        $this->assertEquals(0.0, (float) $sheet->getCell('H2')->getValue());
        $this->assertEquals(0.0, (float) $sheet->getCell('I2')->getValue());

        $expectedDateSerial = ExcelDate::PHPToExcel(
            CarbonImmutable::createFromFormat('!Y-m-d', $this->date(2), 'Asia/Jakarta'),
        );
        $this->assertEqualsWithDelta((float) $expectedDateSerial, (float) $sheet->getCell('E2')->getValue(), 0.0001);
        $this->assertSame('dd-mm-yyyy', $sheet->getStyle('E2')->getNumberFormat()->getFormatCode());
        $this->assertSame('"Rp"#,##0', $sheet->getStyle('G2')->getNumberFormat()->getFormatCode());
        $this->assertSame('INV-001', $sheet->getCell('A3')->getValue());
        $this->assertEquals(1000000.0, (float) $sheet->getCell('G3')->getValue());
        $this->assertEquals(400000.0, (float) $sheet->getCell('H3')->getValue());
        $this->assertEquals(600000.0, (float) $sheet->getCell('I3')->getValue());

        // Total hanya menghitung invoice tidak dibatalkan.
        $this->assertSame('TOTAL', $sheet->getCell('A4')->getValue());
        $this->assertEquals(1000000.0, (float) $sheet->getCell('G4')->getValue());
        $this->assertEquals(400000.0, (float) $sheet->getCell('H4')->getValue());
        $this->assertEquals(600000.0, (float) $sheet->getCell('I4')->getValue());
        $this->assertTrue($sheet->getStyle('A4')->getFont()->getBold());
        $this->assertSame('"Rp"#,##0', $sheet->getStyle('G4')->getNumberFormat()->getFormatCode());
        $this->assertArrayHasKey('A5:J5', $sheet->getMergeCells());
        $this->assertSame('DOKUMEN INTERNAL LSP KOMSINDO', $sheet->getCell('A5')->getValue());

        $summary = $this->sheetMap($spreadsheet, 1);
        $this->assertSame('Laporan Invoice', $summary['Laporan']);
        $this->assertSame('DOKUMEN INTERNAL LSP KOMSINDO', $summary['Dokumen']);
        $this->assertSame('LSP Komsindo Uji', $summary['Organisasi']);
        $this->assertSame('Jl. Uji No. 1', $summary['Alamat']);
        $this->assertSame('kontak@uji.test', $summary['Kontak']);
        $this->assertSame(
            ReportFormatter::date($this->dateFrom).' s.d. '.ReportFormatter::date($this->dateTo),
            $summary['Periode'],
        );
        $this->assertStringContainsString('(Asia/Jakarta)', $summary['Dibuat Pada']);
        $this->assertSame('Superadmin LSP', $summary['Dibuat Oleh']);
        $this->assertSame('2', $summary['Jumlah Baris']);
        $this->assertSame('5000', $summary['Batas Ekspor']);
        $this->assertSame('Tidak', $summary['Data Terpotong']);
        $this->assertSame('Rp1.000.000 (1.000.000,00)', $summary['Total Invoice']);
        $spreadsheet->disconnectWorksheets();

        // Format angka bulat pada rekap keuangan memakai pemisah ribuan.
        $financeResponse = $this->actingAs($this->superadmin)
            ->get($this->exportUrl('finance', $this->range(['format' => 'xlsx'])))
            ->assertOk();
        $financeSpreadsheet = $this->loadXlsx((string) $financeResponse->getContent());
        $financeSheet = $financeSpreadsheet->getSheet(0);
        $this->assertSame('Jumlah Transaksi', $financeSheet->getCell('C1')->getValue());
        $this->assertSame('#,##0', $financeSheet->getStyle('C2')->getNumberFormat()->getFormatCode());
        $this->assertSame('"Rp"#,##0', $financeSheet->getStyle('D2')->getNumberFormat()->getFormatCode());
        $this->assertSame('integer', gettype($financeSheet->getCell('C2')->getValue()));
        $financeSpreadsheet->disconnectWorksheets();
    }

    public function test_pdf_export_private_headers_magic_filename_and_logo_options(): void
    {
        $logo = $this->createLogoFile();

        try {
            config()->set('sim_serti.reports.logo_path', $logo);
            $expectedDataUri = 'data:image/png;base64,'.base64_encode((string) file_get_contents($logo));
            $this->assertSame($expectedDataUri, ReportExportSupport::logoDataUri());

            $response = $this->actingAs($this->superadmin)
                ->get($this->exportUrl('finance_invoices', $this->range(['format' => 'pdf'])))
                ->assertOk();
            $content = (string) $response->getContent();
            $this->assertPrivateDownload($response, 'application/pdf', 'keuangan-invoice', 'pdf', $content);
            $this->assertStringStartsWith('%PDF-', $content);
            $this->assertGreaterThan(1000, strlen($content));

            config()->set('sim_serti.reports.logo_path', 'https://example.test/logo.png');
            $this->assertNull(ReportExportSupport::logoDataUri());

            config()->set('sim_serti.reports.logo_path', '../logo.png');
            $this->assertNull(ReportExportSupport::logoDataUri());

            $fake = sys_get_temp_dir().DIRECTORY_SEPARATOR.'report_fake_'.uniqid('', true).'.png';
            file_put_contents($fake, 'bukan gambar png');
            try {
                config()->set('sim_serti.reports.logo_path', $fake);
                $this->assertNull(ReportExportSupport::logoDataUri());
            } finally {
                @unlink($fake);
            }

            config()->set('sim_serti.reports.logo_path', null);
            $this->assertNull(ReportExportSupport::logoDataUri());
        } finally {
            @unlink($logo);
        }
    }

    public function test_pdf_view_contains_required_metadata_table_totals_footer_page_numbers_and_masked_nik(): void
    {
        config()->set('sim_serti.reports.organization_name', 'LSP Komsindo Uji');
        config()->set('sim_serti.reports.organization_address', 'Jl. Uji No. 1');
        config()->set('sim_serti.reports.organization_contact', 'kontak@uji.test');
        $logo = $this->createLogoFile();

        try {
            config()->set('sim_serti.reports.logo_path', $logo);

            $data = $this->buildExportData('applicants', $this->range(), $this->superadmin);
            $html = $this->renderPdfView($data);

            $this->assertStringContainsString('data:image/png;base64,'.base64_encode((string) file_get_contents($logo)), $html);
            $this->assertStringContainsString('LSP Komsindo Uji', $html);
            $this->assertStringContainsString('Jl. Uji No. 1', $html);
            $this->assertStringContainsString('kontak@uji.test', $html);
            $this->assertStringContainsString('DOKUMEN INTERNAL LSP KOMSINDO', $html);
            $this->assertStringContainsString('Laporan Asesi', $html);
            $this->assertStringContainsString(e($data['catalog']['description']), $html);
            $this->assertStringContainsString(
                ReportFormatter::date($data['filter']->fromDate()).' s.d. '.ReportFormatter::date($data['filter']->toDate()),
                $html,
            );
            $this->assertStringContainsString('21-12-2026 13:45 (Asia/Jakarta)', $html);
            $this->assertStringContainsString('Dibuat Oleh', $html);
            $this->assertStringContainsString('Superadmin LSP', $html);
            $this->assertStringContainsString('3 baris (batas 5.000)', $html);
            $this->assertStringContainsString('Nomor Induk Asesi', $html);
            $this->assertStringContainsString('Nama Lengkap', $html);
            $this->assertStringContainsString('APP-004', $html);
            $this->assertStringContainsString('Asesi Empat', $html);
            $this->assertStringContainsString('************0004', $html);
            $this->assertStringNotContainsString('3201010101010004', $html);
            $this->assertStringContainsString('NIK disamarkan; laporan internal baca-saja, bukan dokumen resmi BNSP.', $html);
            $this->assertStringContainsString('Halaman {PAGE_NUM} dari {PAGE_COUNT}', $html);
            $this->assertStringContainsString('page_text', $html);

            $financeData = $this->buildExportData('finance_invoices', $this->range(['search' => 'INV-001']), $this->superadmin);
            $financeHtml = $this->renderPdfView($financeData);
            $this->assertStringContainsString('Laporan Invoice', $financeHtml);
            $this->assertStringContainsString('Nomor Invoice', $financeHtml);
            $this->assertStringContainsString('Total Invoice', $financeHtml);
            $this->assertStringContainsString('Total Dibayar (Terverifikasi)', $financeHtml);
            $this->assertStringContainsString('Sisa Tagihan', $financeHtml);
            $this->assertStringContainsString('INV-001', $financeHtml);
            $this->assertStringContainsString('Rp1.000.000', $financeHtml);
            $this->assertStringContainsString('Rp400.000', $financeHtml);
            $this->assertStringContainsString('Rp600.000', $financeHtml);
            $this->assertStringContainsString('TOTAL', $financeHtml);
            $this->assertStringContainsString('Invoice dibatalkan tidak dihitung dalam total tagihan.', $financeHtml);
            $this->assertStringContainsString('DOKUMEN INTERNAL LSP KOMSINDO', $financeHtml);
        } finally {
            @unlink($logo);
        }
    }

    public function test_export_column_subset_and_invalid_columns_are_validated(): void
    {
        $response = $this->actingAs($this->superadmin)
            ->get($this->exportUrl('finance_invoices', $this->range([
                'format' => 'csv',
                'columns' => 'total_amount,invoice_number',
            ])))
            ->assertOk();

        $rows = $this->csvRows((string) $response->getContent());
        $this->assertSame(['Nomor Invoice', 'Total Invoice'], $rows[0]);
        $this->assertSame('INV-002', $rows[1][0]);
        $this->assertSame('750000.00', $rows[1][1]);
        $this->assertSame('INV-001', $rows[2][0]);
        $this->assertSame('1000000.00', $rows[2][1]);
        $this->assertSame(['TOTAL', '1000000.00'], $rows[3]);
        $this->assertSame(['DOKUMEN INTERNAL LSP KOMSINDO'], $rows[4]);

        $this->actingAs($this->superadmin)
            ->getJson($this->exportUrl('finance_invoices', $this->range([
                'format' => 'csv',
                'columns' => 'invoice_number,kolom_rahasia',
            ])))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['columns']);

        // Hanya ekspor valid sebelumnya yang tercatat; permintaan kolom tidak valid tidak menambah audit.
        $this->assertSame(1, AuditLog::query()->where('action', 'report.export')->count());
        $this->assertSame('finance_invoices', ((array) AuditLog::query()->firstOrFail()->new_values)['report_key']);
    }

    public function test_export_scope_matches_page_scope_for_mitra_tuk_and_asesor(): void
    {
        $cases = [
            [$this->adminMitra, 'applicants', 'name'],
            [$this->adminTuk, 'registrations', 'registration_number'],
            [$this->asesor1User, 'assessments', 'execution_number'],
        ];

        foreach ($cases as [$user, $key, $rawColumn]) {
            $page = $this->actingAs($user)
                ->get($this->reportUrl($key, $this->range()))
                ->assertOk();
            $pageValues = array_column($this->rawRows($page), $rawColumn);
            $this->assertNotEmpty($pageValues);

            $export = $this->actingAs($user)
                ->get($this->exportUrl($key, $this->range(['format' => 'csv'])))
                ->assertOk();
            $rows = $this->csvRows((string) $export->getContent());
            $dataRows = array_slice($rows, 1, -1);
            $headers = $rows[0];
            $columnIndex = array_search($key === 'applicants' ? 'Nama Lengkap' : ($key === 'registrations' ? 'Nomor Registrasi' : 'Nomor Asesmen'), $headers, true);
            $this->assertIsInt($columnIndex);
            $exportValues = array_column($dataRows, $columnIndex);
            $this->assertSame($pageValues, $exportValues, "Scope ekspor {$key} harus sama dengan halaman.");
        }

        $this->actingAs($this->adminMitra)
            ->get($this->exportUrl('applicants', $this->range(['format' => 'csv', 'mitra_id' => $this->mitra2->id])))
            ->assertForbidden();
        $this->actingAs($this->adminTuk)
            ->get($this->exportUrl('registrations', $this->range(['format' => 'csv', 'tuk_id' => $this->tuk2->id])))
            ->assertForbidden();
        $this->actingAs($this->asesor1User)
            ->get($this->exportUrl('assessments', $this->range(['format' => 'csv', 'tuk_id' => $this->tuk2->id])))
            ->assertForbidden();
        $this->actingAs($this->superadmin)
            ->get($this->exportUrl('applicants', $this->range(['format' => 'csv', 'mitra_id' => 999999])))
            ->assertForbidden();

        // Hanya 3 halaman dan 3 ekspor berizin yang tercatat; filter 403 tidak diaudit.
        $this->assertSame(3, AuditLog::query()->where('action', 'report.open')->count());
        $this->assertSame(3, AuditLog::query()->where('action', 'report.export')->count());
    }

    public function test_export_validation_rejects_invalid_format_period_status_report_type_sort_and_pagination(): void
    {
        $badRequests = [
            [$this->exportUrl('applicants', $this->range()), 'format'],
            [$this->exportUrl('applicants', $this->range(['format' => 'docx'])), 'format'],
            [$this->exportUrl('applicants', ['date_from' => $this->dateTo, 'date_to' => $this->dateFrom, 'format' => 'csv']), 'date_to'],
            [$this->exportUrl('applicants', [
                'date_from' => $this->today->subDays(366)->toDateString(),
                'date_to' => $this->dateTo,
                'format' => 'csv',
            ]), 'date_to'],
            [$this->exportUrl('applicants', $this->range(['format' => 'csv', 'status' => 'status-tidak-ada'])), 'status'],
            [$this->exportUrl('applicants', $this->range(['format' => 'csv', 'sort' => 'email'])), 'sort'],
            [$this->exportUrl('applicants', $this->range(['format' => 'csv', 'per_page' => 4])), 'per_page'],
            [$this->exportUrl('applicants', $this->range(['format' => 'csv', 'report_type' => 'finance'])), 'report_type'],
            [$this->exportUrl('finance', $this->range(['format' => 'csv', 'report_type' => 'applicants'])), 'report_type'],
            [$this->exportUrl('applicants', $this->range(['format' => 'csv', 'columns' => 'tidak_ada'])), 'columns'],
        ];

        foreach ($badRequests as [$url, $errorKey]) {
            $this->actingAs($this->superadmin)
                ->getJson($url)
                ->assertStatus(422)
                ->assertJsonValidationErrors([$errorKey]);
        }

        $this->assertSame(0, AuditLog::query()->count());
    }

    public function test_finance_report_type_export_uses_selected_tab_and_audits_resolved_report(): void
    {
        $response = $this->actingAs($this->superadmin)
            ->get($this->exportUrl('finance', $this->range([
                'format' => 'csv',
                'report_type' => 'finance_invoices',
            ])))
            ->assertOk();

        $rows = $this->csvRows((string) $response->getContent());
        $this->assertSame('Nomor Invoice', $rows[0][0]);
        $this->assertSame('INV-002', $rows[1][0]);
        $this->assertSame('INV-001', $rows[2][0]);
        $this->assertSame('TOTAL', $rows[3][0]);

        $log = AuditLog::query()->where('action', 'report.export')->firstOrFail();
        $meta = (array) $log->new_values;
        $this->assertSame('finance_invoices', $meta['report_key']);
        $this->assertSame('keuangan/invoice', $meta['report_slug']);
        $this->assertSame('finance_invoices', $meta['filters']['report_type']);
        $this->assertSame(2, $meta['row_count']);
        $this->assertFalse($meta['truncated']);
    }

    public function test_export_audit_metadata_omits_search_and_pii_and_history_lists_safe_metadata(): void
    {
        $secretNik = '3201010101010004';
        $response = $this->actingAs($this->superadmin)
            ->get($this->exportUrl('applicants', $this->range([
                'format' => 'csv',
                'search' => $secretNik,
                'status' => 'verified',
                'columns' => 'applicant_number,name,nik',
                'scheme_id' => $this->scheme1->id,
            ])))
            ->assertOk();
        $this->assertStringContainsString('************0004', (string) $response->getContent());
        $this->assertStringNotContainsString($secretNik, (string) $response->getContent());

        $this->assertSame(1, AuditLog::query()->count());
        $log = AuditLog::query()->firstOrFail();
        $this->assertSame('report.export', $log->action);
        $this->assertSame('report', $log->entity_type);
        $this->assertNull($log->entity_id);
        $this->assertNull($log->old_values);
        $this->assertSame($this->superadmin->id, $log->user_id);
        $this->assertSame('Superadmin LSP', $log->actor_name);

        $meta = (array) $log->new_values;
        $this->assertSame('applicants', $meta['report_key']);
        $this->assertSame('asesi', $meta['report_slug']);
        $this->assertSame($this->dateFrom, $meta['from']);
        $this->assertSame($this->dateTo, $meta['to']);
        $this->assertSame('csv', $meta['format']);
        $this->assertSame(['applicant_number', 'name', 'nik'], $meta['columns']);
        $this->assertSame(1, $meta['row_count']);
        $this->assertFalse($meta['truncated']);
        $this->assertTrue($meta['filters']['search_applied']);
        $this->assertSame($this->scheme1->id, $meta['filters']['scheme_id']);
        $this->assertSame('verified', $meta['filters']['status']);

        $encoded = (string) json_encode($log->new_values);
        $this->assertStringNotContainsString($secretNik, $encoded);
        $this->assertStringNotContainsString('Asesi Empat', $encoded);
        $this->assertStringNotContainsString($secretNik, (string) $log->summary);
        $this->assertStringContainsString('Laporan Asesi', (string) $log->summary);
        $this->assertStringContainsString('CSV', (string) $log->summary);

        $history = $this->actingAs($this->superadmin)
            ->get(route('admin.reports.exports.index'))
            ->assertOk()
            ->assertSee('Riwayat Ekspor Laporan')
            ->assertSee('Laporan Asesi')
            ->assertSee('CSV')
            ->assertSee('Pencarian aktif')
            ->assertSee('3 kolom')
            ->assertSee('DOKUMEN INTERNAL LSP KOMSINDO')
            ->assertDontSee($secretNik)
            ->assertDontSee('Asesi Empat');
        $logs = $history->viewData('logs');
        $this->assertSame(1, $logs->total());
        $row = $logs->items()[0];
        $this->assertSame('Laporan Asesi', $row['report_title']);
        $this->assertSame('CSV', $row['format']);
        $this->assertSame(1, $row['row_count']);
        $this->assertFalse($row['truncated']);
        $this->assertSame(['applicant_number', 'name', 'nik'], $row['columns']);
        $this->assertTrue($row['search_applied']);
        $this->assertSame($this->scheme1->id, $row['scheme_id']);
        $this->assertSame('verified', $row['status']);

        $this->actingAs($this->adminLsp)
            ->get(route('admin.reports.exports.index'))
            ->assertOk()
            ->assertSee('Laporan Asesi');
        $this->actingAs($this->direktur)
            ->get(route('admin.reports.exports.index'))
            ->assertOk()
            ->assertSee('Laporan Asesi');
        $this->actingAs($this->adminMitra)
            ->get(route('admin.reports.exports.index'))
            ->assertForbidden();
        $this->actingAs($this->asesor1User)
            ->get(route('admin.reports.exports.index'))
            ->assertForbidden();
    }

    public function test_export_truncation_limit_is_enforced_in_csv_xlsx_pdf_and_audit(): void
    {
        config()->set('sim_serti.reports.export_max_rows', 1);

        $csv = $this->actingAs($this->superadmin)
            ->get($this->exportUrl('applicants', $this->range(['format' => 'csv'])))
            ->assertOk();
        $rows = $this->csvRows((string) $csv->getContent());
        $this->assertCount(3, $rows);
        $this->assertSame('Asesi Empat', $rows[1][1]);
        $this->assertSame(['DOKUMEN INTERNAL LSP KOMSINDO'], $rows[2]);

        $xlsx = $this->actingAs($this->superadmin)
            ->get($this->exportUrl('applicants', $this->range(['format' => 'xlsx'])))
            ->assertOk();
        $spreadsheet = $this->loadXlsx((string) $xlsx->getContent());
        $summary = $this->sheetMap($spreadsheet, 1);
        $this->assertSame('1', $summary['Jumlah Baris']);
        $this->assertSame('1', $summary['Batas Ekspor']);
        $this->assertSame('Ya', $summary['Data Terpotong']);
        $this->assertArrayHasKey('Catatan', $summary);
        $this->assertSame('DOKUMEN INTERNAL LSP KOMSINDO', $spreadsheet->getSheet(0)->getCell('A3')->getValue());
        $spreadsheet->disconnectWorksheets();

        $pdf = $this->actingAs($this->superadmin)
            ->get($this->exportUrl('applicants', $this->range(['format' => 'pdf'])))
            ->assertOk();
        $this->assertStringStartsWith('%PDF-', (string) $pdf->getContent());
        $data = $this->buildExportData('applicants', $this->range(), $this->superadmin);
        $html = $this->renderPdfView($data);
        $this->assertStringContainsString('Data melebihi batas ekspor 1 baris.', $html);
        $this->assertStringContainsString('1 baris (batas 1)', $html);

        $logs = AuditLog::query()->where('action', 'report.export')->orderBy('id')->get();
        $this->assertCount(3, $logs);
        foreach ($logs as $log) {
            $meta = (array) $log->new_values;
            $this->assertSame(1, $meta['row_count']);
            $this->assertTrue($meta['truncated']);
        }
    }

    public function test_empty_dataset_export_contains_headers_internal_label_and_zero_rows(): void
    {
        $emptyRange = [
            'date_from' => $this->today->subDays(300)->toDateString(),
            'date_to' => $this->today->subDays(290)->toDateString(),
        ];

        $csvResponse = $this->actingAs($this->superadmin)
            ->get($this->exportUrl('applicants', array_merge($emptyRange, ['format' => 'csv'])))
            ->assertOk();
        $rows = $this->csvRows((string) $csvResponse->getContent());
        $this->assertCount(2, $rows);
        $this->assertSame('Nomor Induk Asesi', $rows[0][0]);
        $this->assertSame(['DOKUMEN INTERNAL LSP KOMSINDO'], $rows[1]);

        $log = AuditLog::query()->where('action', 'report.export')->firstOrFail();
        $meta = (array) $log->new_values;
        $this->assertSame(0, $meta['row_count']);
        $this->assertFalse($meta['truncated']);
    }
}
