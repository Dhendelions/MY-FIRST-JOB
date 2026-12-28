<?php

namespace Tests\Feature;

use App\Models\FisheriesGroup;
use App\Models\MonthlyWorkspace;
use App\Models\OperationalYear;
use App\Models\PayrollAttendance;
use App\Models\PayrollAttendanceDay;
use App\Models\PayrollBoronganBatch;
use App\Models\PayrollBoronganItem;
use App\Models\PayrollBoronganSummary;
use App\Models\PayrollEmployee;
use App\Models\PayrollRecord;
use App\Models\PayrollThrRecord;
use App\Models\SpreadsheetCell;
use App\Models\SpreadsheetSheet;
use App\Models\User;
use App\Services\CompanyAnalyticsService;
use App\Services\Payroll\PayrollCalculationService;
use App\Services\Payroll\PayrollThrService;
use App\Services\PayrollWorkspaceInitializer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class CompanyAnalyticsCentralizedReportingTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();

        $this->owner = User::create([
            'name' => 'Owner Exec',
            'email' => 'owner_exec@test.com',
            'password' => bcrypt('password'),
            'role' => 'owner',
            'role_title' => 'Owner',
            'is_active' => true,
        ]);

        $this->admin = User::create([
            'name' => 'Admin Staff',
            'email' => 'admin_exec@test.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'role_title' => 'Admin',
            'is_active' => true,
        ]);
    }

    public function test_all_eight_reporting_sections_bri_bni_separation_and_rank_parity(): void
    {
        $y2027 = OperationalYear::create([
            'year' => 2027,
            'is_active' => false,
            'is_archived' => true,
            'created_by' => $this->owner->id,
        ]);
        $y2028 = OperationalYear::create([
            'year' => 2028,
            'is_active' => true,
            'is_archived' => false,
            'created_by' => $this->owner->id,
        ]);

        // Historical 2027 baseline for YoY testing
        [$mw27, $grp27] = $this->createMonthGroup($y2027, 1, 'Januari');
        $this->seedRankSheet($grp27, $mw27, [
            2 => 200000000, 3 => 120000000, 4 => 80000000, 5 => 20000000, 6 => 10000000, 7 => 50000000,
            10 => 5000000, 11 => 3000000, 13 => 8000000,
        ]);

        // 2028 Month 1 (Januari) & Month 2 (Februari)
        [$mwJan, $grpJan] = $this->createMonthGroup($y2028, 1, 'Januari');
        $this->seedStandardAnalisaWorkbook($grpJan, $mwJan, [
            'rm_kg' => 10000,
            'fillet_kg' => 4200,
            'fg_products' => [
                ['a' => '0.5', 'b' => 'Isi 3', 'kg' => 2500, 'price' => 40000],
                ['a' => 'Ntrl/ Prtn', 'b' => '', 'kg' => 3000, 'price' => 60000],
            ],
            'timbunan_kg' => 200,
            'side_products' => [
                ['a' => 'Belly', 'kg' => 500, 'price' => 10000],
            ],
            'treat_pct' => 135.5,
            'total_rendemen_pct' => 58.2,
            'rm_value' => 180000000,
            'cost_rows' => [
                8 => ['label' => 'MC Ready', 'amount' => 5000000],      // supporting
                11 => ['label' => 'Non Phospate', 'amount' => 3000000], // supporting
                13 => ['label' => 'Transport', 'amount' => 4000000],    // operational
                14 => ['label' => 'Listrik', 'amount' => 6000000],      // utility
                19 => ['label' => 'Sewa', 'amount' => 2000000],         // other
            ],
            'bri' => 11400000,
            'bni' => 7800000,
        ]);

        // Populate Payroll (Absensi, Borongan, Payroll, THR) for Januari 2028
        $emp1 = PayrollEmployee::create([
            'employee_code' => 'EMP-001',
            'name' => 'Ahmad',
            'department' => 'Produksi',
            'role_type' => 'operasional',
            'base_salary' => 5000000,
            'eligible_for_thr' => true,
            'is_active' => true,
        ]);
        $emp2 = PayrollEmployee::create([
            'employee_code' => 'EMP-002',
            'name' => 'Sari',
            'department' => 'Staf',
            'role_type' => 'staf',
            'base_salary' => 6000000,
            'eligible_for_thr' => true,
            'is_active' => true,
        ]);

        $periodJan = app(PayrollWorkspaceInitializer::class)->initializePeriod($mwJan, [$emp1->id, $emp2->id]);

        // Attendance day records on emp1
        $att1 = PayrollAttendance::where('payroll_period_id', $periodJan->id)->where('employee_id', $emp1->id)->firstOrFail();
        $day1 = PayrollAttendanceDay::where('payroll_attendance_id', $att1->id)->where('day_number', 1)->firstOrFail();
        $day1->update(['bongkar' => 200000, 'muat' => 100000, 'lembur' => 150000, 'overtime' => 50000, 'absen' => 0]);
        $day2 = PayrollAttendanceDay::where('payroll_attendance_id', $att1->id)->where('day_number', 2)->firstOrFail();
        $day2->update(['absen' => 2]);
        $att1->refresh();
        $att1->recalculateTotals();

        // Borongan batch & summaries
        $batch = PayrollBoronganBatch::create([
            'payroll_period_id' => $periodJan->id,
            'date_label' => '05 Jan',
            'transaction_date' => '2028-01-05',
            'raw_material_kg' => 1000,
            'total_assigned_bahan_kg' => 1000,
            'total_yield_hasil_kg' => 450,
            'rate_per_kg' => 2000,
            'total_rupiah' => 900000,
            'sort_order' => 1,
        ]);
        PayrollBoronganItem::create([
            'borongan_batch_id' => $batch->id,
            'worker_name' => 'Tim Alpha',
            'raw_material_kg' => 600,
            'fillet_yield_kg' => 270,
            'rate_per_kg' => 2000,
            'wage_rupiah' => 540000,
        ]);
        PayrollBoronganItem::create([
            'borongan_batch_id' => $batch->id,
            'worker_name' => 'Tim Beta',
            'raw_material_kg' => 400,
            'fillet_yield_kg' => 180,
            'rate_per_kg' => 2000,
            'wage_rupiah' => 360000,
        ]);
        PayrollBoronganSummary::create([
            'payroll_period_id' => $periodJan->id,
            'worker_name' => 'Tim Alpha',
            'total_rm_kg' => 600,
            'total_hasil_kg' => 270,
            'total_gross_wage' => 540000,
            'pending_wage' => 60000,
            'total_payable_wage' => 600000,
            'paid_wage' => 500000,
            'payment_status' => PayrollRecord::PAYMENT_PENDING,
        ]);
        PayrollBoronganSummary::create([
            'payroll_period_id' => $periodJan->id,
            'worker_name' => 'Tim Beta',
            'total_rm_kg' => 400,
            'total_hasil_kg' => 180,
            'total_gross_wage' => 360000,
            'pending_wage' => 0,
            'total_payable_wage' => 360000,
            'paid_wage' => 360000,
            'payment_status' => PayrollRecord::PAYMENT_PAID,
        ]);

        // Payroll & THR updates
        $calcSvc = app(PayrollCalculationService::class);
        $rec1 = PayrollRecord::where('payroll_period_id', $periodJan->id)->where('employee_id', $emp1->id)->firstOrFail();
        $rec2 = PayrollRecord::where('payroll_period_id', $periodJan->id)->where('employee_id', $emp2->id)->firstOrFail();
        $calcSvc->updatePayrollInputs($rec1, ['base_salary' => 5000000, 'bonus' => 500000]);
        $calcSvc->updatePayrollInputs($rec2, ['base_salary' => 6000000, 'bonus' => 400000]);
        $calcSvc->updatePaymentStatus($rec2, PayrollRecord::PAYMENT_PAID, 'Transfer');

        $thr1 = PayrollThrRecord::where('payroll_period_id', $periodJan->id)->where('employee_id', $emp1->id)->firstOrFail();
        app(PayrollThrService::class)->updateThrRecord($thr1, ['thr_amount' => 3000000, 'payment_status' => PayrollRecord::PAYMENT_PAID]);
        $thr2 = PayrollThrRecord::where('payroll_period_id', $periodJan->id)->where('employee_id', $emp2->id)->firstOrFail();
        app(PayrollThrService::class)->updateThrRecord($thr2, ['thr_amount' => 2500000, 'payment_status' => PayrollRecord::PAYMENT_UNPAID]);

        // Compute Consolidated Overview
        $service = app(CompanyAnalyticsService::class);
        $ov = $service->getCompanyOverview(2028, null, $this->owner);

        // A. Production
        $this->assertEquals(10000.0, $ov['operational_summary']['total_rm_kg']);
        $this->assertEquals(4200.0, $ov['operational_summary']['total_fillet_kg']);
        $this->assertEquals(5300.0, $ov['operational_summary']['total_finished_goods_kg']); // (2500 + 3000) - 200 timbunan
        $this->assertEquals(500.0, $ov['operational_summary']['total_side_product_kg']);
        $this->assertEquals(200.0, $ov['operational_summary']['total_timbunan_kg']);
        $this->assertEquals(135.5, $ov['operational_summary']['treat_pct']);

        // B. Cost (Supporting 8M, Operational 4M, Utility 6M, Other 2M -> Total 20M)
        $this->assertEquals(20000000.0, $ov['cost_summary']['total_production_cost']);
        $this->assertEquals(8000000.0, $ov['cost_summary']['supporting_material_cost']);
        $this->assertEquals(4000000.0, $ov['cost_summary']['operational_cost']);
        $this->assertEquals(6000000.0, $ov['cost_summary']['utility_cost']);
        $this->assertEquals(2000000.0, $ov['cost_summary']['other_expenses']);

        // C. Margin (Sales = 2500*40000 + 3000*60000 - 200*60000 = 268,000,000; RM = 180,000,000; Margin = 88,000,000)
        $this->assertEquals(268000000.0, $ov['margin_summary']['total_sales_value']);
        $this->assertEquals(180000000.0, $ov['margin_summary']['total_raw_material_value']);
        $this->assertEquals(88000000.0, $ov['margin_summary']['total_margin']);
        $this->assertNotEmpty($ov['margin_summary']['by_product']);
        $this->assertNotEmpty($ov['margin_summary']['by_commodity']);

        // D. Financial (Strict Rank Formula: Net Profit = Margin 88M - Cost 20M - Payroll) & Separate BRI/BNI
        $expectedPayroll = $ov['financial_summary']['total_payroll'];
        $this->assertEquals(88000000.0 - 20000000.0 - $expectedPayroll, $ov['financial_summary']['total_nett']);
        $this->assertEquals(11400000.0, $ov['financial_summary']['bank_bri']);
        $this->assertEquals(7800000.0, $ov['financial_summary']['bank_bni']);
        $this->assertEquals(19200000.0, $ov['financial_summary']['total_bank']);

        // E. Attendance
        $this->assertTrue($ov['attendance_summary']['has_data']);
        $this->assertEquals(2, $ov['attendance_summary']['total_absences']);
        $this->assertEquals(300000, $ov['attendance_summary']['total_loading_unloading']);
        $this->assertEquals(200000, $ov['attendance_summary']['total_all_overtime']);

        // F. Borongan
        $this->assertTrue($ov['borongan_summary']['has_data']);
        $this->assertEquals(450.0, $ov['borongan_summary']['total_output_kg']);
        $this->assertEquals(960000.0, $ov['borongan_summary']['total_payable_wage']);
        $this->assertEquals(860000.0, $ov['borongan_summary']['total_paid_wage']);
        $this->assertCount(2, $ov['borongan_summary']['worker_groups']);

        // G. Payroll
        $this->assertEquals(11000000.0, $ov['payroll_overview']['total_base_salary']);
        $this->assertEquals(900000.0, $ov['payroll_overview']['total_bonuses']);
        $this->assertEquals(300000.0, $ov['payroll_overview']['total_loading_unloading_payments']);
        $this->assertEquals(200000.0, $ov['payroll_overview']['total_overtime_payments']);

        // H. THR
        $this->assertEquals(5500000.0, $ov['thr_summary']['total_thr_obligations']);
        $this->assertEquals(2, $ov['thr_summary']['eligible_employees_count']);
        $this->assertEquals(3000000.0, $ov['thr_summary']['total_thr_paid']);
        $this->assertEquals(2500000.0, $ov['thr_summary']['outstanding_thr_payments']);

        // Render HTML Overview and check all 8 section headings & BRI/BNI separation
        $res = $this->actingAs($this->owner)->get(route('company.analytics', ['tab' => 'overview', 'year' => 2028]));
        $res->assertOk()
            ->assertSee('1. Ringkasan Produksi (Analisa)')
            ->assertSee('2. Ringkasan Biaya (Cost)')
            ->assertSee('3. Ringkasan Margin &amp; Breakdown Produk / Komoditas', false)
            ->assertSee('4. Ringkasan Keuangan (Financial Summary)')
            ->assertSee('Saldo Bank (BRI &amp; BNI)', false)
            ->assertSee('5. Ringkasan Absensi (Attendance)')
            ->assertSee('6. Ringkasan Borongan (Piecework)')
            ->assertSee('7. Ringkasan Penggajian (Payroll) &amp; 8. THR', false)
            ->assertSee('Tim Alpha')
            ->assertSee('11.400.000')
            ->assertSee('7.800.000');

        // YoY Comparison verification
        $yoy = $service->getYearlyComparison($this->owner);
        $this->assertCount(2, $yoy['comparison']);
        $this->assertNull($yoy['comparison'][0]['yoy']['omset_yoy_pct']);
        $this->assertEquals(34.0, $yoy['comparison'][1]['yoy']['omset_yoy_pct']); // (268M - 200M) / 200M * 100 = +34%
    }

    public function test_dynamic_multi_commodity_and_multi_product_and_date_range_filtering(): void
    {
        $year = OperationalYear::create([
            'year' => 2028,
            'is_active' => true,
            'is_archived' => false,
            'created_by' => $this->owner->id,
        ]);

        [$mwJan, $grpJan] = $this->createMonthGroup($year, 1, 'Januari');

        // Commodity A: CustomUdang
        $this->seedStandardAnalisaWorkbook($grpJan, $mwJan, [
            'commodity_suffix' => 'Komoditas Udang Vaname',
            'rm_kg' => 5000,
            'fillet_kg' => 2000,
            'fg_products' => [
                ['a' => 'Size 30', 'b' => 'PTO', 'kg' => 2000, 'price' => 90000],
            ],
            'timbunan_kg' => 0,
            'side_products' => [],
            'rm_value' => 100000000,
            'cost_rows' => [8 => ['label' => 'MC Ready', 'amount' => 10000000]],
        ]);

        // Commodity B: CustomKakap
        $this->seedStandardAnalisaWorkbook($grpJan, $mwJan, [
            'commodity_suffix' => 'Komoditas Kakap Merah',
            'rm_kg' => 3000,
            'fillet_kg' => 1500,
            'fg_products' => [
                ['a' => 'Skin On', 'b' => 'Super', 'kg' => 1500, 'price' => 50000],
            ],
            'timbunan_kg' => 0,
            'side_products' => [],
            'rm_value' => 45000000,
            'cost_rows' => [8 => ['label' => 'MC Ready', 'amount' => 5000000]],
        ]);

        $service = app(CompanyAnalyticsService::class);

        // 1. All Commodities consolidated (180M + 75M = 255M Omset)
        $all = $service->getCompanyOverview(2028, null, $this->owner);
        $this->assertEquals(255000000.0, $all['financial_summary']['total_omset']);
        $this->assertEquals(8000.0, $all['operational_summary']['total_rm_kg']);
        $this->assertCount(2, $all['filter_options']['commodities']);
        $this->assertCount(2, $all['filter_options']['products']);

        // 2. Single Commodity filter (Komoditas Kakap Merah only -> 75M Omset, 3000 Kg RM)
        $singleComm = $service->getCompanyOverview(2028, null, $this->owner, ['commodity' => 'komoditas_kakap_merah']);
        $this->assertEquals(75000000.0, $singleComm['financial_summary']['total_omset']);
        $this->assertEquals(3000.0, $singleComm['operational_summary']['total_rm_kg']);
        $this->assertEquals(5000000.0, $singleComm['cost_summary']['total_production_cost']);

        // 3. Single Product filter (Size 30 — PTO only -> 180M Omset, 2000 Kg FG)
        $singleProd = $service->getCompanyOverview(2028, null, $this->owner, ['product' => 'size_30_pto']);
        $this->assertEquals(180000000.0, $singleProd['financial_summary']['total_omset']);
        $this->assertEquals(2000.0, $singleProd['operational_summary']['total_finished_goods_kg']);

        // 4. Empty month range (Maret..April has no data -> clearly unavailable, distinct from 0)
        $emptyScope = $service->getCompanyOverview(2028, null, $this->owner, ['month_from' => 3, 'month_to' => 4]);
        $this->assertFalse($emptyScope['has_data']);
        $this->assertFalse($emptyScope['financial_summary']['has_data']);

        // 5. Strict Owner-only protection
        $this->actingAs($this->admin)
            ->get(route('company.analytics', ['year' => 2028, 'commodity' => 'komoditas_kakap_merah']))
            ->assertForbidden();
    }

    private function createMonthGroup(OperationalYear $year, int $month, string $name): array
    {
        $group = FisheriesGroup::create([
            'name' => "{$name} {$year->year}",
            'category' => 'Bulanan',
            'invite_code' => "AN{$year->year}{$month}",
            'created_by' => $this->owner->id,
            'operational_year' => $year->year,
            'operational_month' => $month,
        ]);

        $mw = MonthlyWorkspace::create([
            'year_id' => $year->id,
            'month' => $month,
            'name' => $name,
            'group_id' => $group->id,
            'status' => 'active',
        ]);

        return [$mw, $group];
    }

    private function seedRankSheet(FisheriesGroup $group, MonthlyWorkspace $mw, array $valuesByRow, string $suffix = ''): void
    {
        $name = $suffix !== '' ? "Rank - {$suffix}" : 'Rank';
        $sheet = $group->sheets()->create([
            'name' => $name,
            'category' => 'rank',
            'monthly_workspace_id' => $mw->id,
        ]);
        $colC = $sheet->columns()->create(['letter' => 'C', 'title' => 'Total', 'sort_order' => 3, 'width' => 140]);
        foreach ($valuesByRow as $rOrder => $val) {
            $row = $sheet->rows()->create(['sort_order' => $rOrder]);
            SpreadsheetCell::create(['row_id' => $row->id, 'column_id' => $colC->id, 'value' => (string) $val, 'version' => 1]);
        }
    }

    private function seedStandardAnalisaWorkbook(FisheriesGroup $group, MonthlyWorkspace $mw, array $cfg): void
    {
        $suffix = $cfg['commodity_suffix'] ?? '';
        $meta = $suffix !== '' ? ['commodity' => $suffix] : null;
        $sheetSuffix = $suffix !== '' ? " - {$suffix}" : '';

        // 1. Analisa Sheet
        $analisa = $group->sheets()->create([
            'name' => "Analisa{$sheetSuffix}",
            'category' => 'okt-analisa',
            'monthly_workspace_id' => $mw->id,
            'metadata' => $meta,
        ]);
        $aCols = $this->createColumns($analisa, ['A', 'B', 'M']);
        $this->setRowCells($analisa, 4, $aCols, ['A' => 'RM', 'M' => (string) $cfg['rm_kg']]);
        $this->setRowCells($analisa, 5, $aCols, ['A' => 'Rendemen Fillet', 'M' => (string) $cfg['fillet_kg']]);
        $this->setRowCells($analisa, 7, $aCols, ['A' => 'Finished Goods']);

        $rNum = 8;
        $fgSum = 0.0;
        foreach ($cfg['fg_products'] as $p) {
            $fgSum += $p['kg'];
            $this->setRowCells($analisa, $rNum, $aCols, ['A' => $p['a'], 'B' => $p['b'], 'M' => (string) $p['kg']]);
            $rNum++;
        }
        $timbunan = (float) ($cfg['timbunan_kg'] ?? 0.0);
        $this->setRowCells($analisa, 16, $aCols, ['A' => 'Timbunan', 'M' => (string) $timbunan]);
        $this->setRowCells($analisa, 17, $aCols, ['M' => (string) ($fgSum - $timbunan)]);

        $this->setRowCells($analisa, 19, $aCols, ['A' => 'Side Produk']);
        $spOrder = 20;
        foreach ($cfg['side_products'] as $sp) {
            $this->setRowCells($analisa, $spOrder, $aCols, ['A' => $sp['a'], 'M' => (string) $sp['kg']]);
            $spOrder++;
        }
        if (isset($cfg['treat_pct'])) {
            $this->setRowCells($analisa, 28, $aCols, ['A' => 'Treat.', 'M' => (string) $cfg['treat_pct']]);
        }
        if (isset($cfg['total_rendemen_pct'])) {
            $this->setRowCells($analisa, 29, $aCols, ['A' => 'Total Rendemen', 'M' => (string) $cfg['total_rendemen_pct']]);
        }

        // 2. Margin Sheet
        $margin = $group->sheets()->create([
            'name' => "Margin{$sheetSuffix}",
            'category' => 'okt-analisa',
            'monthly_workspace_id' => $mw->id,
            'metadata' => $meta,
        ]);
        $mCols = $this->createColumns($margin, ['A', 'B', 'R', 'T']);
        $this->setRowCells($margin, 4, $mCols, ['A' => 'RM', 'R' => (string) $cfg['rm_kg'], 'T' => (string) $cfg['rm_value']]);
        $this->setRowCells($margin, 6, $mCols, ['A' => 'Finished Goods']);
        $mrNum = 7;
        $salesSum = 0.0;
        foreach ($cfg['fg_products'] as $p) {
            $lineSales = $p['kg'] * $p['price'];
            $salesSum += $lineSales;
            $this->setRowCells($margin, $mrNum, $mCols, [
                'A' => $p['a'],
                'B' => $p['b'],
                'R' => (string) $p['kg'],
                'T' => (string) $lineSales,
            ]);
            $mrNum++;
        }
        $timbunanSales = $timbunan * 60000;
        $totalSales = $salesSum - $timbunanSales;
        $this->setRowCells($margin, 15, $mCols, ['A' => 'Timbunan', 'R' => (string) $timbunan, 'T' => (string) $timbunanSales]);
        $this->setRowCells($margin, 16, $mCols, ['R' => (string) ($fgSum - $timbunan), 'T' => (string) $totalSales]);

        $this->setRowCells($margin, 17, $mCols, ['A' => 'Side Produk']);
        $mspOrder = 18;
        $spSales = 0.0;
        foreach ($cfg['side_products'] as $sp) {
            $lineSales = $sp['kg'] * $sp['price'];
            $spSales += $lineSales;
            $this->setRowCells($margin, $mspOrder, $mCols, ['A' => $sp['a'], 'R' => (string) $sp['kg'], 'T' => (string) $lineSales]);
            $mspOrder++;
        }
        $this->setRowCells($margin, 21, $mCols, ['A' => 'Total', 'T' => (string) $spSales]);
        $grossMargin = $totalSales - (float) $cfg['rm_value'];
        $this->setRowCells($margin, 23, $mCols, ['A' => 'Margin', 'T' => (string) $grossMargin]);

        // 3. Cost Sheet
        $cost = $group->sheets()->create([
            'name' => "Cost{$sheetSuffix}",
            'category' => 'okt-analisa',
            'monthly_workspace_id' => $mw->id,
            'metadata' => $meta,
        ]);
        $cCols = $this->createColumns($cost, ['A', 'B', 'X']);
        $totalCost = 0.0;
        foreach ($cfg['cost_rows'] as $rIdx => $cRow) {
            $totalCost += $cRow['amount'];
            $this->setRowCells($cost, $rIdx, $cCols, ['B' => $cRow['label'], 'X' => (string) $cRow['amount']]);
        }
        $this->setRowCells($cost, 22, $cCols, ['X' => (string) $totalCost]);

        // 4. Rank Sheet
        $this->seedRankSheet($group, $mw, [
            2 => $totalSales,
            3 => $cfg['rm_value'],
            4 => $grossMargin,
            5 => $totalCost,
            6 => 0,
            7 => $grossMargin - $totalCost,
            10 => $cfg['bri'] ?? 0,
            11 => $cfg['bni'] ?? 0,
            13 => ($cfg['bri'] ?? 0) + ($cfg['bni'] ?? 0),
        ], $suffix);
    }

    private function createColumns(SpreadsheetSheet $sheet, array $letters): array
    {
        $map = [];
        foreach ($letters as $idx => $letter) {
            $map[$letter] = $sheet->columns()->create([
                'letter' => $letter,
                'title' => $letter,
                'sort_order' => $idx + 1,
                'width' => 120,
            ])->id;
        }
        return $map;
    }

    private function setRowCells(SpreadsheetSheet $sheet, int $rowOrder, array $colIds, array $valuesByLetter): void
    {
        $row = $sheet->rows()->create(['sort_order' => $rowOrder]);
        foreach ($valuesByLetter as $letter => $val) {
            SpreadsheetCell::create([
                'row_id' => $row->id,
                'column_id' => $colIds[$letter],
                'value' => $val,
                'version' => 1,
            ]);
        }
    }
}
