<?php

namespace Tests\Feature;

use App\Models\FisheriesGroup;
use App\Models\MonthlyWorkspace;
use App\Models\OperationalYear;
use App\Models\PayrollAttendance;
use App\Models\PayrollEmployee;
use App\Models\PayrollPeriod;
use App\Models\PayrollRecord;
use App\Models\PayrollThrRecord;
use App\Models\User;
use App\Services\Payroll\PayrollFormulaParityEngine;
use App\Services\PayrollWorkspaceInitializer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayrollFormulaParityAndBackendTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::create([
            'name' => 'Owner Payroll',
            'email' => 'owner_parity@test.com',
            'password' => bcrypt('password'),
            'role' => 'owner',
            'role_title' => 'Owner',
        ]);

        $this->admin = User::create([
            'name' => 'Admin NonPayroll',
            'email' => 'admin_parity@test.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'role_title' => 'Admin',
        ]);
    }

    private function createOperationalYear(int $year, bool $archived = false): OperationalYear
    {
        $opYear = OperationalYear::create([
            'year' => $year,
            'is_active' => !$archived,
            'is_archived' => $archived,
            'created_by' => $this->owner->id,
        ]);

        for ($month = 1; $month <= 12; $month++) {
            $monthName = MonthlyWorkspace::getMonthName($month);
            $group = FisheriesGroup::create([
                'name' => "{$monthName} {$year}",
                'category' => 'Bulanan',
                'location' => 'Utama',
                'pond_count' => 5,
                'invite_code' => FisheriesGroup::generateInviteCode('OPS'),
                'created_by' => $this->owner->id,
                'operational_year' => $year,
                'operational_month' => $month,
            ]);

            MonthlyWorkspace::create([
                'year_id' => $opYear->id,
                'month' => $month,
                'name' => $monthName,
                'group_id' => $group->id,
                'status' => 'active',
            ]);
        }

        app(PayrollWorkspaceInitializer::class)->initializeYearPeriods($opYear);

        return $opYear->fresh(['monthlyWorkspaces', 'payrollPeriods']);
    }

    public function test_calendar_cycles_handle_leap_years_february_30_and_31_day_months(): void
    {
        $nonLeap2027 = $this->createOperationalYear(2027);
        $leap2028 = $this->createOperationalYear(2028);

        // March 2027 cut-off (21 Feb 2027 -> 20 Mar 2027) = 28 days
        $mar2027 = MonthlyWorkspace::where('year_id', $nonLeap2027->id)->where('month', 3)->firstOrFail()->payrollPeriod;
        $this->assertSame('2027-02-21', $mar2027->cut_off_start_date->toDateString());
        $this->assertSame('2027-03-20', $mar2027->cut_off_end_date->toDateString());
        $this->assertSame(28, $mar2027->calendar_days);

        // March 2028 leap-year cut-off (21 Feb 2028 -> 20 Mar 2028) = 29 days
        $mar2028 = MonthlyWorkspace::where('year_id', $leap2028->id)->where('month', 3)->firstOrFail()->payrollPeriod;
        $this->assertSame('2028-02-21', $mar2028->cut_off_start_date->toDateString());
        $this->assertSame('2028-03-20', $mar2028->cut_off_end_date->toDateString());
        $this->assertSame(29, $mar2028->calendar_days);

        // May 2027 cut-off (21 Apr -> 20 May) = 30 days
        $may2027 = MonthlyWorkspace::where('year_id', $nonLeap2027->id)->where('month', 5)->firstOrFail()->payrollPeriod;
        $this->assertSame(30, $may2027->calendar_days);

        // November 2027 cut-off (21 Oct -> 20 Nov) = 31 days
        $nov2027 = MonthlyWorkspace::where('year_id', $nonLeap2027->id)->where('month', 11)->firstOrFail()->payrollPeriod;
        $this->assertSame(31, $nov2027->calendar_days);
    }

    public function test_excel_formula_parity_for_payroll_absensi_and_borongan_cross_sheet_calculations(): void
    {
        $this->actingAs($this->owner);
        $year2027 = $this->createOperationalYear(2027);

        // Create representative employees matching reference Payroll.xlsx figures
        $dianResp = $this->postJson(route('payroll.employees.store'), [
            'employee_code' => 'STF-01',
            'name' => 'Staf Satu',
            'role_type' => 'staf',
            'base_salary' => 5900000,
            'reference_base_salary' => 5900000,
            'staff_allowance' => 500000, // =300000+200000
        ])->assertCreated();
        $dianId = $dianResp->json('data.id');

        $dewoResp = $this->postJson(route('payroll.employees.store'), [
            'employee_code' => 'OPS-01',
            'name' => 'Operator Satu',
            'role_type' => 'operasional',
            'base_salary' => 3250000, // =2750000+500000
            'reference_base_salary' => 3250000,
        ])->assertCreated();
        $dewoId = $dewoResp->json('data.id');

        $effendiResp = $this->postJson(route('payroll.employees.store'), [
            'employee_code' => 'OPS-02',
            'name' => 'Operator Dua',
            'role_type' => 'operasional',
            'base_salary' => 1300000,
            'reference_base_salary' => 1000000,
        ])->assertCreated();
        $effendiId = $effendiResp->json('data.id');

        // Assign employees to November 2027 (31-day cycle)
        $this->postJson(route('payroll.periods.assign-employees', [2027, 11]), [
            'employee_ids' => [$dianId, $dewoId, $effendiId],
        ])->assertOk();

        // Record Absensi activities for Operator Satu and verify cross-sheet propagation into Payroll
        $dewoAttendance = PayrollAttendance::where('employee_id', $dewoId)->firstOrFail();
        $this->putJson(route('payroll.absensi.update-day', [$dewoAttendance->id, 1]), [
            'bongkar' => 150000,
            'muat' => 75000,
            'lembur' => 50000,
            'overtime' => 25000,
            'absen' => 100000,
        ])->assertOk();
        $this->putJson(route('payroll.absensi.update-day', [$dewoAttendance->id, 2]), [
            'bongkar' => 50000,
        ])->assertOk();

        $dewoAttendance->refresh();
        $this->assertSame(200000, $dewoAttendance->total_bongkar);
        $this->assertSame(75000, $dewoAttendance->total_muat);
        $this->assertSame(50000, $dewoAttendance->total_lembur);
        $this->assertSame(25000, $dewoAttendance->total_overtime);
        $this->assertSame(100000, $dewoAttendance->total_absen);
        $this->assertSame(250000, $dewoAttendance->net_productivity); // (200k+75k+50k+25k) - 100k
        // Unresolved prior external link [1]Absensi!FK stays null until supplied
        $this->assertNull($dewoAttendance->grand_total_absen);

        // Add Borongan batch & worker items (rate = 1650/kg), Pendingan, and Paid
        $batchResp = $this->postJson(route('payroll.borongan.batches.store', [2027, 11]), [
            'date_label' => '2 Nop',
            'raw_material_kg' => 250,
            'items' => [
                ['worker_name' => 'B Har', 'raw_material_kg' => 100, 'fillet_yield_kg' => 40],
                ['worker_name' => 'B Katri', 'raw_material_kg' => 80, 'fillet_yield_kg' => 30],
                ['worker_name' => 'Tika', 'raw_material_kg' => 70, 'fillet_yield_kg' => 25],
            ],
        ])->assertCreated();

        $batchData = $batchResp->json('data');
        $this->assertSame('250.00', $batchData['total_assigned_bahan_kg']); // 100+80+70
        $this->assertSame('95.00', $batchData['total_yield_hasil_kg']);     // 40+30+25
        $this->assertSame('100.00', $batchData['assigned_percentage']);     // 250/250 * 100
        $this->assertSame('38.00', $batchData['yield_percentage']);         // 95/250 * 100
        $this->assertSame('156750.00', $batchData['total_rupiah']);         // 95 * 1650

        // Reconcile Pendingan + Paid for B Har -> E19 = 66000 + 14000 = 80000, E21 = 80000 - 75000 = 5000
        $this->putJson(route('payroll.borongan.reconciliation.update', [2027, 11]), [
            'worker_name' => 'B Har',
            'pending_wage' => 14000,
            'paid_wage' => 75000,
            'payment_status' => 'partial',
        ])->assertOk()
          ->assertJsonPath('data.total_gross_wage', '66000.00')
          ->assertJsonPath('data.average_yield_percentage', '40.00')
          ->assertJsonPath('data.total_payable_wage', '80000.00')
          ->assertJsonPath('data.difference_wage', '5000.00');

        // Reconcile Paid for B Katri (49500) & Tika (41250)
        $this->putJson(route('payroll.borongan.reconciliation.update', [2027, 11]), [
            'worker_name' => 'B Katri',
            'paid_wage' => 49500,
            'payment_status' => 'paid',
        ])->assertOk();
        $this->putJson(route('payroll.borongan.reconciliation.update', [2027, 11]), [
            'worker_name' => 'Tika',
            'paid_wage' => 41250,
            'payment_status' => 'paid',
        ])->assertOk();

        // Check Payroll master summary & Excel formula parity
        $payrollResp = $this->getJson(route('payroll.records.index', [2027, 11]))->assertOk();
        $records = collect($payrollResp->json('data.records'))->keyBy('employee_id');

        // Dian (Staff): J = 5900000.00, L2/L3 staff_total_salary = 5900000 + 500000 = 6400000.00
        $this->assertSame('5900000.00', $records[$dianId]['net_salary']);
        $this->assertSame('6400000.00', $records[$dianId]['staff_total_salary']);
        $this->assertSame('0.00', $records[$dianId]['salary_variance']);

        // Dewo: C = 3250000, E=200000, F=75000, G=50000, H=25000, I=100000 => J = 3250000 + 250000 = 3500000
        // L = 3250000/31 = 104838.71, M = 3500000/31 = 112903.23, N = (3500000+250000)/31 = 120967.74
        // R = 3250000/26 = 125000.00, S = 3500000/26 = 134615.38
        $this->assertSame('3500000.00', $records[$dewoId]['net_salary']);
        $this->assertSame('104838.71', $records[$dewoId]['rate_per_calendar_day']);
        $this->assertSame('112903.23', $records[$dewoId]['rate_per_calendar_day_net']);
        $this->assertSame('120967.74', $records[$dewoId]['adjusted_daily_rate']);
        $this->assertSame('125000.00', $records[$dewoId]['rate_per_work_day']);
        $this->assertSame('134615.38', $records[$dewoId]['rate_per_work_day_net']);

        // Effendi: C = 1300000, P = 1000000 => Q = 300000.00
        $this->assertSame('1300000.00', $records[$effendiId]['net_salary']);
        $this->assertSame('300000.00', $records[$effendiId]['salary_variance']);

        // Master totals J30 = 5900000 + 3500000 + 1300000 = 10700000.00
        // Borongan Paid F37 = 75000 + 49500 + 41250 = 165750.00
        // Overall J38 = 10700000 + 165750 = 10865750.00
        // Budget Target J39 = 60000000.00, Variance J40 = 49134250.00
        $totals = $payrollResp->json('data.totals');
        $this->assertSame('10700000.00', $totals['regular_totals']['J30_net_payroll']);
        $this->assertSame('39300000.00', $totals['payroll_budget_variance']);
        $this->assertSame('165750.00', $totals['total_trimming_paid']);
        $this->assertSame('9834250.00', $totals['trimming_budget_variance']);
        $this->assertSame('10865750.00', $totals['overall_payroll_total']);
        $this->assertSame('60000000.00', $totals['overall_budget_target']);
        $this->assertSame('49134250.00', $totals['overall_budget_variance']);
    }

    public function test_blank_vs_zero_distinction_avoids_div_zero_and_calculates_only_when_inputs_present(): void
    {
        $this->actingAs($this->owner);
        $year2027 = $this->createOperationalYear(2027);

        // Employee with NO configured salary (null operational cells)
        $blankEmp = PayrollEmployee::create([
            'employee_code' => 'BLK-01',
            'name' => 'Karyawan Kosong',
            'role_type' => 'operasional',
            'base_salary' => 0.00,
        ]);

        $this->postJson(route('payroll.periods.assign-employees', [2027, 11]), [
            'employee_ids' => [$blankEmp->id],
        ])->assertOk();

        $record = PayrollRecord::where('employee_id', $blankEmp->id)->firstOrFail();

        // Blank row: ALL calculated outputs MUST stay null (NOT 0.00 or 250000/31!)
        $this->assertNull($record->base_salary);
        $this->assertNull($record->net_salary);
        $this->assertNull($record->adjusted_daily_rate);
        $this->assertNull($record->rate_per_calendar_day);
        $this->assertNull($record->salary_variance);

        // Explicitly enter genuine zero (0) for base_salary -> calculates genuine zero & (0+250000)/31 = 8064.52!
        $this->putJson(route('payroll.records.update', $record->id), [
            'base_salary' => 0,
        ])->assertOk()
          ->assertJsonPath('data.base_salary', '0.00')
          ->assertJsonPath('data.net_salary', '0.00')
          ->assertJsonPath('data.adjusted_daily_rate', '8064.52');

        // Borongan yield when raw_material_kg is blank or zero must stay null (no #DIV/0!)
        $batch = $this->postJson(route('payroll.borongan.batches.store', [2027, 11]), [
            'date_label' => '5 Nop',
        ])->assertCreated()->json('data');

        $this->putJson(route('payroll.borongan.items.upsert', $batch['id']), [
            'worker_name' => 'B Har',
            'raw_material_kg' => null,
            'fillet_yield_kg' => 10,
        ])->assertOk()
          ->assertJsonPath('data.wage_rupiah', '16500.00')
          ->assertJsonPath('data.yield_percentage', null);
    }

    public function test_thr_preserves_excel_sum_without_inventing_formula_and_master_edit_does_not_mutate_history(): void
    {
        $this->actingAs($this->owner);
        $this->createOperationalYear(2027);

        $emp = $this->postJson(route('payroll.employees.store'), [
            'employee_code' => 'THR-01',
            'name' => 'Karyawan THR',
            'role_type' => 'operasional',
            'base_salary' => 2500000,
        ])->assertCreated()->json('data');

        $this->postJson(route('payroll.periods.assign-employees', [2027, 11]), [
            'employee_ids' => [$emp['id']],
        ])->assertOk();

        // Initially THR amount and Total THR are null (no auto-invented THR calculation)
        $thrResp = $this->getJson(route('payroll.thr.index', [2027, 11]))->assertOk();
        $this->assertNull($thrResp->json('data.E26_total_thr'));
        $thrRecordId = $thrResp->json('data.records.0.id');
        $this->assertNull($thrResp->json('data.records.0.thr_amount'));

        // Owner sets explicit THR amount and service months -> E26 = SUM(E2:E25)
        $this->putJson(route('payroll.thr.update', $thrRecordId), [
            'service_months' => 14,
            'thr_amount' => 2500000,
            'payment_status' => 'paid',
        ])->assertOk()
          ->assertJsonPath('data.thr_amount', '2500000.00')
          ->assertJsonPath('data.payment_status', 'paid');

        $this->getJson(route('payroll.thr.index', [2027, 11]))
            ->assertOk()
            ->assertJsonPath('data.E26_total_thr', '2500000.00');

        // Updating employee master base_salary must NOT overwrite historical PayrollRecord or PayrollThrRecord
        $this->putJson(route('payroll.employees.update', $emp['id']), [
            'base_salary' => 4000000,
        ])->assertOk();

        $this->assertDatabaseHas('payroll_records', [
            'employee_id' => $emp['id'],
            'base_salary' => '2500000.00',
        ]);
        $this->assertDatabaseHas('payroll_thr_records', [
            'employee_id' => $emp['id'],
            'base_salary' => '2500000.00',
        ]);
    }

    public function test_owner_only_authorization_archived_lock_and_unresolved_external_reference_audit(): void
    {
        $this->createOperationalYear(2027);
        $archived2025 = $this->createOperationalYear(2025, true);

        $emp = PayrollEmployee::create([
            'employee_code' => 'SEC-01',
            'name' => 'Karyawan Uji',
            'role_type' => 'operasional',
            'base_salary' => 2000000,
        ]);

        // Admin MUST be blocked (403) across all Payroll endpoints
        $this->actingAs($this->admin);
        $this->getJson(route('payroll.employees.index'))->assertForbidden();
        $this->postJson(route('payroll.employees.store'), ['name' => 'Hack', 'role_type' => 'operasional'])->assertForbidden();
        $this->getJson(route('payroll.periods.show', [2027, 11]))->assertForbidden();
        $this->getJson(route('payroll.records.index', [2027, 11]))->assertForbidden();
        $this->getJson(route('payroll.thr.index', [2027, 11]))->assertForbidden();

        // Owner sees unresolved external dependency audit cleanly (33 formulas across 3 missing workbooks)
        $this->actingAs($this->owner);
        $auditResp = $this->getJson(route('payroll.periods.formula-audit', [2027, 11]))->assertOk();
        $this->assertSame('unresolved_external_references', $auditResp->json('data.completeness_status'));
        $this->assertTrue($auditResp->json('data.has_unresolved_external_references'));
        $this->assertSame(33, $auditResp->json('data.unresolved_formula_count'));
        $this->assertCount(4, $auditResp->json('data.external_references'));

        // Locked / archived year blocks mutations with 422
        $archivedPeriod = MonthlyWorkspace::where('year_id', $archived2025->id)->where('month', 11)->firstOrFail()->payrollPeriod;
        $this->assertTrue($archivedPeriod->isLocked());
        $this->postJson(route('payroll.periods.assign-employees', [2025, 11]), [
            'employee_ids' => [$emp->id],
        ])->assertStatus(422);
    }
}
