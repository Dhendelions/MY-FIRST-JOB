<?php

namespace Tests\Feature;

use App\Models\FisheriesGroup;
use App\Models\MonthlyWorkspace;
use App\Models\OperationalYear;
use App\Models\PayrollBoronganSummary;
use App\Models\PayrollEmployee;
use App\Models\PayrollPeriod;
use App\Models\PayrollRecord;
use App\Models\PayrollThrRecord;
use App\Models\SpreadsheetCell;
use App\Models\User;
use App\Services\CompanyAnalyticsService;
use App\Services\Payroll\PayrollCalculationService;
use App\Services\Payroll\PayrollThrService;
use App\Services\PayrollWorkspaceInitializer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PayrollAnalyticsIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();

        $this->owner = User::create([
            'name' => 'Owner Analytics',
            'email' => 'owner_p6@test.com',
            'password' => bcrypt('password'),
            'role' => 'owner',
            'role_title' => 'Owner',
            'is_active' => true,
        ]);

        $this->admin = User::create([
            'name' => 'Admin Blocked',
            'email' => 'admin_p6@test.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'role_title' => 'Admin',
            'is_active' => true,
        ]);
    }

    public function test_owner_can_access_all_five_analytics_tabs_and_payroll_indicators(): void
    {
        $year = $this->createYearWithMonth(2027, 11, 'November', false);

        $this->actingAs($this->owner)
            ->get(route('company.analytics', ['tab' => 'overview', 'year' => 2027]))
            ->assertOk()
            ->assertSee('Analitik Perusahaan')
            ->assertSee('1. Ringkasan')
            ->assertSee('2. Analitik Keuangan')
            ->assertSee('3. Analitik Operasional')
            ->assertSee('4. Analitik Payroll')
            ->assertSee('5. Uang Makan')
            ->assertSee('6. Komparasi Tahunan')
            ->assertSee('Total Biaya Payroll')
            ->assertSee('Jumlah Karyawan')
            ->assertSee('Status Penggajian');

        $this->actingAs($this->owner)
            ->get(route('company.analytics', ['tab' => 'financial', 'year' => 2027]))
            ->assertOk()
            ->assertSee('Buku Besar Finansial Konsolidasi');

        $this->actingAs($this->owner)
            ->get(route('company.analytics', ['tab' => 'operational', 'year' => 2027]))
            ->assertOk()
            ->assertSee('Rincian Pengeluaran Bahan Pendukung', false);

        $this->actingAs($this->owner)
            ->get(route('company.analytics', ['tab' => 'payroll', 'year' => 2027]))
            ->assertOk()
            ->assertSee('Tren Payroll Bulanan')
            ->assertSee('Ringkasan Payroll per Karyawan')
            ->assertSee('Status Pembayaran Payroll')
            ->assertSee('Rekapitulasi Payroll Bulanan');

        $this->actingAs($this->owner)
            ->get(route('company.analytics', ['tab' => 'comparison']))
            ->assertOk()
            ->assertSee('Perbandingan Kinerja Konsolidasi Lintas Tahun Operasional');

        $this->actingAs($this->owner)
            ->get(route('company.yearly-comparison'))
            ->assertOk()
            ->assertSee('Beban Payroll (Rp)');
    }

    public function test_financial_analytics_prevents_double_counting_and_distinguishes_recorded_vs_paid_payroll(): void
    {
        [$year, $mw] = $this->createYearWithMonthAndReturnBoth(2027, 11, 'November', false);
        $group = $mw->group;

        // 1. Analisa Rank sheet with Omset=500M, RM=300M, Margin=200M, Cost=50M, and duplicate/stale Rank!C6 Payroll=60M
        $rankSheet = $group->sheets()->create([
            'name' => 'Rank',
            'category' => 'rank',
            'monthly_workspace_id' => $mw->id,
        ]);
        $colC = $rankSheet->columns()->create(['letter' => 'C', 'title' => 'Total', 'sort_order' => 3, 'width' => 140]);
        foreach ([2 => 500000000, 3 => 300000000, 4 => 200000000, 5 => 50000000, 6 => 60000000, 7 => 90000000, 13 => 20000000] as $rowNum => $val) {
            $row = $rankSheet->rows()->create(['sort_order' => $rowNum]);
            SpreadsheetCell::create(['row_id' => $row->id, 'column_id' => $colC->id, 'value' => (string) $val, 'version' => 1]);
        }

        // 2. Operational sheets preserved untouched (Analisa & Cost)
        $analisaSheet = $group->sheets()->create(['name' => 'Analisa', 'category' => 'analisa', 'monthly_workspace_id' => $mw->id]);
        $colA = $analisaSheet->columns()->create(['letter' => 'A', 'title' => 'Input', 'sort_order' => 1, 'width' => 100]);
        foreach ([4 => 8000, 5 => 3200, 17 => 5000] as $rNum => $val) {
            $row = $analisaSheet->rows()->create(['sort_order' => $rNum]);
            SpreadsheetCell::create(['row_id' => $row->id, 'column_id' => $colA->id, 'value' => (string) $val, 'version' => 1]);
        }

        // 3. Populate authoritative Payroll DB (Regular=40M with 25M paid, Borongan=10M with 7M paid, THR=5M unpaid => Recorded=55M, Paid=32M)
        $emp1 = $this->createEmployee('Siti Aminah', 'EMP-01', 'staf', 25000000);
        $emp2 = $this->createEmployee('Budi Santoso', 'EMP-02', 'operasional', 15000000);

        $period = app(PayrollWorkspaceInitializer::class)->initializePeriod($mw, [$emp1->id, $emp2->id]);
        $calcService = app(PayrollCalculationService::class);

        $rec1 = PayrollRecord::where('payroll_period_id', $period->id)->where('employee_id', $emp1->id)->firstOrFail();
        $rec2 = PayrollRecord::where('payroll_period_id', $period->id)->where('employee_id', $emp2->id)->firstOrFail();

        $calcService->updatePayrollInputs($rec1, ['base_salary' => 25000000]);
        $calcService->updatePayrollInputs($rec2, ['base_salary' => 15000000]);
        $calcService->updatePaymentStatus($rec1, PayrollRecord::PAYMENT_PAID, 'Transfer'); // 25M paid, 15M remains unpaid

        PayrollBoronganSummary::create([
            'payroll_period_id' => $period->id,
            'worker_name' => 'B Har',
            'total_gross_wage' => 10000000,
            'pending_wage' => 0,
            'total_payable_wage' => 10000000,
            'paid_wage' => 7000000,
            'difference_wage' => 3000000,
            'payment_status' => PayrollRecord::PAYMENT_PENDING,
        ]);

        $thr1 = PayrollThrRecord::where('payroll_period_id', $period->id)->where('employee_id', $emp1->id)->firstOrFail();
        app(PayrollThrService::class)->updateThrRecord($thr1, [
            'thr_amount' => 5000000,
            'payment_status' => PayrollRecord::PAYMENT_UNPAID,
        ]);

        $service = app(CompanyAnalyticsService::class);
        $finData = $service->getFinancialAnalytics($year);
        $fin = $finData['financial_summary'];
        $ops = $service->getOperationalAnalytics($year)['operational_summary'];

        // Verify zero double-counting: Payroll = 40M + 10M + 5M = 55M (Rank!C6 60M NOT added!)
        $this->assertEquals(500000000.0, $fin['total_omset']);
        $this->assertEquals(200000000.0, $fin['total_margin']);
        $this->assertEquals(50000000.0, $fin['total_cost']);
        $this->assertEquals(55000000.0, $fin['total_payroll']);
        $this->assertEquals(32000000.0, $fin['total_payroll_paid']);
        $this->assertEquals(23000000.0, $fin['total_payroll_unpaid']);

        // Consolidated Net Profit: Margin (200M) - Ops Cost (50M) - Recorded Payroll (55M) = 95M
        $this->assertEquals(95000000.0, $fin['total_nett']);
        // Cash-basis Net Profit: Margin (200M) - Ops Cost (50M) - Paid Payroll (32M) = 118M
        $this->assertEquals(118000000.0, $fin['total_nett_cash']);

        // Operational metrics remain untouched & exact
        $this->assertEquals(8000.0, $ops['total_rm_kg']);
        $this->assertEquals(3200.0, $ops['total_fillet_kg']);
        $this->assertEquals(40.0, $ops['rendemen_fillet_pct']);
        $this->assertEquals(5000.0, $ops['total_finished_goods_kg']);
    }

    public function test_payroll_analytics_tab_computes_accurate_kpis_charts_and_tables(): void
    {
        [$year, $mwNov] = $this->createYearWithMonthAndReturnBoth(2027, 11, 'November', false);

        $empStaf = $this->createEmployee('Dian Staf', 'STF-01', 'staf', 6000000);
        $empOps = $this->createEmployee('Kevin Ops', 'OPS-01', 'operasional', 3000000);

        $period = app(PayrollWorkspaceInitializer::class)->initializePeriod($mwNov, [$empStaf->id, $empOps->id]);
        $calcService = app(PayrollCalculationService::class);

        $recStaf = PayrollRecord::where('payroll_period_id', $period->id)->where('employee_id', $empStaf->id)->firstOrFail();
        $recOps = PayrollRecord::where('payroll_period_id', $period->id)->where('employee_id', $empOps->id)->firstOrFail();

        // Sync attendance absence deduction through actual PayrollAttendance record
        \App\Models\PayrollAttendance::where('payroll_period_id', $period->id)
            ->where('employee_id', $empOps->id)
            ->update(['total_absen' => 250000]);

        $calcService->updatePayrollInputs($recStaf, ['base_salary' => 6000000, 'bonus' => 500000]);
        $calcService->updatePayrollInputs($recOps, ['base_salary' => 3000000, 'bonus' => 200000]);
        $calcService->updatePaymentStatus($recStaf, PayrollRecord::PAYMENT_PAID, 'BCA');

        $thrStaf = PayrollThrRecord::where('payroll_period_id', $period->id)->where('employee_id', $empStaf->id)->firstOrFail();
        app(PayrollThrService::class)->updateThrRecord($thrStaf, [
            'thr_amount' => 4000000,
            'payment_status' => PayrollRecord::PAYMENT_PAID,
        ]);

        // Net Staf = 6.5M (Paid), Net Ops = 3.2M - 250k = 2.95M (Unpaid), Regular = 9.45M, THR = 4M (Paid) => Total = 13.45M, Paid = 10.5M
        $data = app(CompanyAnalyticsService::class)->getPayrollAnalytics($year, null, $this->owner);
        $sum = $data['summary'];

        $this->assertEquals(13450000.0, $sum['total_payroll_cost']);
        $this->assertEquals(10500000.0, $sum['total_payroll_paid']);
        $this->assertEquals(2950000.0, $sum['total_payroll_unpaid']);
        $this->assertEquals(2, $sum['employee_count']);
        $this->assertEquals(4725000.0, $sum['average_salary']); // (6.5M + 2.95M) / 2
        $this->assertEquals(700000.0, $sum['total_bonuses']);
        $this->assertEquals(250000.0, $sum['total_attendance_deductions']);
        $this->assertEquals(4000000.0, $sum['total_thr']);

        $this->assertCount(1, $data['charts']['monthly_payroll_trends']);
        $this->assertCount(2, $data['tables']['employee_summary']);

        $res = $this->actingAs($this->owner)
            ->get(route('company.analytics', ['tab' => 'payroll', 'year' => 2027]));
        $res->assertOk()
            ->assertSee('Dian Staf')
            ->assertSee('Kevin Ops')
            ->assertSee('13.450.000')
            ->assertSee('700.000')
            ->assertSee('250.000')
            ->assertSee('4.000.000');
    }

    public function test_yearly_comparison_and_period_filtering_handle_active_archived_and_monthly_scopes(): void
    {
        [$y2025, $mw2025Oct] = $this->createYearWithMonthAndReturnBoth(2025, 10, 'Oktober', true);
        [$y2026, $mw2026Nov] = $this->createYearWithMonthAndReturnBoth(2026, 11, 'November', false);

        // Add December 2026 as well to verify monthly filter vs full-year scope
        $gDes = FisheriesGroup::create([
            'name' => 'Desember 2026', 'category' => 'Bulanan', 'invite_code' => 'DES2026',
            'created_by' => $this->owner->id, 'operational_year' => 2026, 'operational_month' => 12,
        ]);
        $mw2026Des = MonthlyWorkspace::create([
            'year_id' => $y2026->id, 'month' => 12, 'name' => 'Desember', 'group_id' => $gDes->id, 'status' => 'active',
        ]);

        $emp = $this->createEmployee('Rina Produksi', 'PRD-01', 'operasional', 4000000);
        $init = app(PayrollWorkspaceInitializer::class);
        $calc = app(PayrollCalculationService::class);
        $thrSvc = app(PayrollThrService::class);

        $p25 = $init->initializePeriod($mw2025Oct, [$emp->id]);
        $r25 = PayrollRecord::where('payroll_period_id', $p25->id)->firstOrFail();
        // Temporarily unarchive 2025 for fixture setup, then mark archived
        $y2025->update(['is_archived' => false]);
        $calc->updatePayrollInputs($r25, ['base_salary' => 3500000]);
        $t25 = PayrollThrRecord::where('payroll_period_id', $p25->id)->firstOrFail();
        $thrSvc->updateThrRecord($t25, ['thr_amount' => 1500000, 'payment_status' => 'paid']);
        $y2025->update(['is_archived' => true]);

        $p26Nov = $init->initializePeriod($mw2026Nov, [$emp->id]);
        $r26Nov = PayrollRecord::where('payroll_period_id', $p26Nov->id)->firstOrFail();
        $calc->updatePayrollInputs($r26Nov, ['base_salary' => 4500000]);

        $p26Des = $init->initializePeriod($mw2026Des, [$emp->id]);
        $r26Des = PayrollRecord::where('payroll_period_id', $p26Des->id)->firstOrFail();
        $calc->updatePayrollInputs($r26Des, ['base_salary' => 5500000]);

        $service = app(CompanyAnalyticsService::class);

        // Month filter (November 2026 only -> 4.5M; December 2026 only -> 5.5M; Full year 2026 -> 10M)
        $novData = $service->getPayrollAnalytics($y2026, 11, $this->owner);
        $fullData = $service->getPayrollAnalytics($y2026, null, $this->owner);
        $this->assertEquals(4500000.0, $novData['summary']['total_payroll_cost']);
        $this->assertEquals(10000000.0, $fullData['summary']['total_payroll_cost']);

        // Multi-year comparison includes both Archived 2025 and Active 2026 with Payroll & THR metrics
        $comp = $service->getYearlyComparison($this->owner)['comparison'];
        $this->assertCount(2, $comp);
        $this->assertEquals(2025, $comp[0]['year']);
        $this->assertTrue($comp[0]['is_archived']);
        $this->assertEquals(5000000.0, $comp[0]['payroll']['total_payroll_expense']);
        $this->assertEquals(1500000.0, $comp[0]['payroll']['thr_total']);
        $this->assertEquals(1, $comp[0]['payroll']['employee_count']);

        $this->assertEquals(2026, $comp[1]['year']);
        $this->assertEquals(10000000.0, $comp[1]['payroll']['total_payroll_expense']);
    }

    public function test_admin_and_demoted_owner_are_strictly_denied_from_analytics_and_payroll_endpoints(): void
    {
        $this->createYearWithMonth(2027, 11, 'November', false);

        foreach (['overview', 'financial', 'operational', 'payroll', 'meal_allowance', 'comparison'] as $tab) {
            $this->actingAs($this->admin)
                ->get(route('company.analytics', ['tab' => $tab, 'year' => 2027]))
                ->assertForbidden();

            $this->actingAs($this->admin)
                ->getJson(route('company.analytics', ['tab' => $tab, 'year' => 2027]))
                ->assertForbidden();
        }

        $this->actingAs($this->admin)
            ->get(route('company.analytics.meal-allowance.export', ['year' => 2027]))
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->get(route('company.yearly-comparison'))
            ->assertForbidden();

        // Demoting Owner to Admin in DB denies immediate analytics & payroll access
        $this->actingAs($this->owner);
        $this->get(route('company.analytics', ['tab' => 'payroll', 'year' => 2027]))->assertOk();

        User::where('id', $this->owner->id)->update(['role' => 'admin']);
        $this->get(route('company.analytics', ['tab' => 'payroll', 'year' => 2027]))->assertForbidden();
        $this->getJson(route('company.analytics', ['tab' => 'overview', 'year' => 2027]))->assertForbidden();
    }

    public function test_analytics_cache_hits_and_automatically_invalidates_after_payroll_updates(): void
    {
        [$year, $mw] = $this->createYearWithMonthAndReturnBoth(2027, 11, 'November', false);
        $emp = $this->createEmployee('Budi Cache', 'EMP-C1', 'operasional', 3000000);
        $period = app(PayrollWorkspaceInitializer::class)->initializePeriod($mw, [$emp->id]);
        $rec = PayrollRecord::where('payroll_period_id', $period->id)->firstOrFail();

        $calc = app(PayrollCalculationService::class);
        $calc->updatePayrollInputs($rec, ['base_salary' => 3000000]);

        $service = app(CompanyAnalyticsService::class);

        // First call populates persistent Cache::remember()
        $initial = $service->getPayrollAnalytics($year, null, $this->owner);
        $this->assertEquals(3000000.0, $initial['summary']['total_payroll_cost']);

        // Second call via a fresh service instance hits cache with 0 payroll/analytics queries
        // (only 1 authoritative $viewer->refresh() check on users table)
        DB::flushQueryLog();
        DB::enableQueryLog();
        $cached = (new CompanyAnalyticsService())->getPayrollAnalytics($year, null, $this->owner);
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $payrollQueries = collect($queries)->filter(fn ($q) => str_contains($q['query'], 'payroll'));
        $this->assertCount(0, $payrollQueries);
        $this->assertLessThanOrEqual(1, count($queries));
        $this->assertEquals(3000000.0, $cached['summary']['total_payroll_cost']);

        // Updating payroll automatically invalidates cache and immediately reflects new values
        $calc->updatePayrollInputs($rec->fresh(), ['base_salary' => 3000000, 'bonus' => 750000]);
        $afterUpdate = (new CompanyAnalyticsService())->getPayrollAnalytics($year, null, $this->owner);
        $this->assertEquals(3750000.0, $afterUpdate['summary']['total_payroll_cost']);
        $this->assertEquals(750000.0, $afterUpdate['summary']['total_bonuses']);
    }

    private function createYearWithMonth(int $yearNum, int $monthNum, string $monthName, bool $archived): OperationalYear
    {
        [$year] = $this->createYearWithMonthAndReturnBoth($yearNum, $monthNum, $monthName, $archived);
        return $year;
    }

    private function createYearWithMonthAndReturnBoth(int $yearNum, int $monthNum, string $monthName, bool $archived): array
    {
        $year = OperationalYear::create([
            'year' => $yearNum,
            'is_active' => !$archived,
            'is_archived' => $archived,
            'created_by' => $this->owner->id,
        ]);

        $group = FisheriesGroup::create([
            'name' => "{$monthName} {$yearNum}",
            'category' => 'Bulanan',
            'invite_code' => "P6{$yearNum}{$monthNum}",
            'created_by' => $this->owner->id,
            'operational_year' => $yearNum,
            'operational_month' => $monthNum,
        ]);

        $mw = MonthlyWorkspace::create([
            'year_id' => $year->id,
            'month' => $monthNum,
            'name' => $monthName,
            'group_id' => $group->id,
            'status' => $archived ? 'archived' : 'active',
        ]);

        return [$year, $mw];
    }

    private function createEmployee(string $name, string $code, string $roleType, float $baseSalary): PayrollEmployee
    {
        return PayrollEmployee::create([
            'employee_code' => $code,
            'name' => $name,
            'department' => $roleType === 'staf' ? 'Manajemen' : 'Produksi',
            'role_type' => $roleType,
            'base_salary' => $baseSalary,
            'is_active' => true,
        ]);
    }
}
