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
use App\Models\PayrollPeriod;
use App\Models\PayrollRecord;
use App\Models\PayrollThrRecord;
use App\Models\User;
use App\Services\PayrollWorkspaceInitializer;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use Tests\TestCase;

class PayrollDatabaseArchitectureTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::create([
            'name' => 'Dadhen Owner',
            'email' => 'owner_payroll@test.com',
            'password' => bcrypt('password'),
            'role' => 'owner',
            'role_title' => 'Owner',
        ]);
    }

    /**
     * Helper to create an OperationalYear with 12 MonthlyWorkspaces cleanly
     * without relying on external Analisa template xlsx files.
     */
    private function createYearWithWorkspacesAndPayroll(int $year): OperationalYear
    {
        $opYear = OperationalYear::create([
            'year' => $year,
            'is_active' => true,
            'is_archived' => false,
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
                'is_legacy' => false,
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

    public function test_all_payroll_tables_and_columns_exist(): void
    {
        $expectedTables = [
            'payroll_employees',
            'payroll_periods',
            'payroll_records',
            'payroll_attendances',
            'payroll_attendance_days',
            'payroll_borongan_batches',
            'payroll_borongan_items',
            'payroll_borongan_summaries',
            'payroll_thr_records',
            'payroll_audit_logs',
        ];

        foreach ($expectedTables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Expected table '{$table}' to exist.");
        }

        $this->assertTrue(Schema::hasColumns('payroll_employees', [
            'employee_code', 'name', 'role_type', 'base_salary', 'reference_base_salary',
            'daily_allowance', 'fixed_allowance', 'staff_allowance', 'default_bonus',
            'eligible_for_thr', 'is_active', 'deleted_at',
        ]));

        $this->assertTrue(Schema::hasColumns('payroll_periods', [
            'operational_year_id', 'monthly_workspace_id', 'cut_off_start_date', 'cut_off_end_date',
            'calendar_days', 'work_days', 'trimming_rate_per_kg', 'daily_allowance_constant',
            'staff_allowance_constant', 'payroll_target_budget', 'trimming_target_budget',
            'worksheet_configs', 'status',
        ]));
    }

    public function test_initializing_year_periods_creates_empty_payroll_structures_integrated_with_workspaces(): void
    {
        $this->actingAs($this->owner);

        $opYear = $this->createYearWithWorkspacesAndPayroll(2027);

        $this->assertSame(12, $opYear->monthlyWorkspaces()->count());
        $this->assertSame(12, $opYear->payrollPeriods()->count());

        // Preserve the 28 original employees from Payroll.xlsx (2 Staf + 23 Operasional + 3 Borongan)
        // while keeping ALL operational sample figures / daily transactions strictly empty (null).
        $this->assertSame(28, PayrollEmployee::count());
        $this->assertSame(300, PayrollRecord::count()); // (2 Staf + 23 Ops) x 12 months
        $this->assertSame(276, PayrollAttendance::count()); // 23 Ops x 12 months
        $this->assertSame(276, PayrollThrRecord::count()); // 23 Ops x 12 months
        $this->assertSame(36, PayrollBoronganSummary::count()); // 3 Borongan workers x 12 months

        // All daily grid cells (365 days x 23 Ops = 8,395 day rows) are initialized empty (null)
        $this->assertSame(8395, PayrollAttendanceDay::count());
        $this->assertSame(0, PayrollAttendanceDay::where(function ($q) {
            $q->whereNotNull('bongkar')
                ->orWhereNotNull('muat')
                ->orWhereNotNull('lembur')
                ->orWhereNotNull('overtime')
                ->orWhereNotNull('absen');
        })->count());
        $this->assertSame(0, PayrollBoronganBatch::count());
        $this->assertSame(0, PayrollBoronganItem::count());
        $this->assertSame(0, PayrollRecord::whereNotNull('base_salary')->count());
        $this->assertSame(0, PayrollRecord::whereNotNull('net_salary')->count());
        $this->assertSame(0, PayrollThrRecord::whereNotNull('thr_amount')->count());

        // Inspect November 2027 cut-off cycle (21 Oct - 20 Nov = 31 days) and worksheet configs
        $novWorkspace = MonthlyWorkspace::where('year_id', $opYear->id)->where('month', 11)->firstOrFail();
        $novPeriod = $novWorkspace->payrollPeriod;

        $this->assertNotNull($novPeriod);
        $this->assertSame($opYear->id, $novPeriod->operational_year_id);
        $this->assertSame('2027-10-21', $novPeriod->cut_off_start_date->toDateString());
        $this->assertSame('2027-11-20', $novPeriod->cut_off_end_date->toDateString());
        $this->assertSame(31, $novPeriod->calendar_days);
        $this->assertSame(26, $novPeriod->work_days);
        $this->assertSame('1650.00', $novPeriod->trimming_rate_per_kg);
        $this->assertSame('250000.00', $novPeriod->daily_allowance_constant);
        $this->assertSame('500000.00', $novPeriod->staff_allowance_constant);
        $this->assertSame('50000000.00', $novPeriod->payroll_target_budget);
        $this->assertSame('10000000.00', $novPeriod->trimming_target_budget);
        $this->assertSame(PayrollPeriod::STATUS_DRAFT, $novPeriod->status);

        $configs = $novPeriod->worksheet_configs;
        $this->assertIsArray($configs);
        $this->assertTrue($configs['absensi']['initialized']);
        $this->assertCount(31, $configs['absensi']['cycle_dates']);
        $this->assertFalse($configs['absensi']['previous_absence_roll_forward']);
        $this->assertTrue($configs['borongan']['initialized']);
        $this->assertTrue($configs['payroll']['initialized']);
        $this->assertTrue($configs['thr']['initialized']);

        // Initialization audit log should exist
        $this->assertSame(1, $novPeriod->auditLogs()->where('action', 'period_initialized')->count());

        // Re-initializing an existing month must be idempotent and not create duplicates
        $again = app(PayrollWorkspaceInitializer::class)->initializePeriod($novWorkspace);
        $this->assertSame($novPeriod->id, $again->id);
        $this->assertSame(12, $opYear->payrollPeriods()->count());
    }

    public function test_explicitly_selected_employees_initialize_clean_zeroed_worksheets_without_copying_transactions(): void
    {
        $this->actingAs($this->owner);

        $opYear = $this->createYearWithWorkspacesAndPayroll(2027);
        $octWorkspace = MonthlyWorkspace::where('year_id', $opYear->id)->where('month', 10)->firstOrFail();
        $novWorkspace = MonthlyWorkspace::where('year_id', $opYear->id)->where('month', 11)->firstOrFail();

        $staffEmp = PayrollEmployee::create([
            'employee_code' => 'EMP-001',
            'name' => 'Karyawan Staf Satu',
            'role_type' => PayrollEmployee::ROLE_STAF,
            'base_salary' => 4500000.00,
            'reference_base_salary' => 4000000.00,
            'staff_allowance' => 500000.00,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $opsEmp = PayrollEmployee::create([
            'employee_code' => 'EMP-002',
            'name' => 'Karyawan Ops Dua',
            'role_type' => PayrollEmployee::ROLE_OPERASIONAL,
            'base_salary' => 2750000.00,
            'reference_base_salary' => 2750000.00,
            'fixed_allowance' => 500000.00,
            'is_active' => true,
            'sort_order' => 2,
        ]);

        $boronganEmp = PayrollEmployee::create([
            'employee_code' => 'EMP-003',
            'name' => 'Pekerja Borongan Tiga',
            'role_type' => PayrollEmployee::ROLE_BORONGAN,
            'is_active' => true,
            'sort_order' => 3,
        ]);

        $inactiveEmp = PayrollEmployee::create([
            'employee_code' => 'EMP-004',
            'name' => 'Karyawan Nonaktif',
            'role_type' => PayrollEmployee::ROLE_OPERASIONAL,
            'is_active' => false,
        ]);

        $initializer = app(PayrollWorkspaceInitializer::class);

        // Simulate transactions in October to prove November does NOT copy them
        $initializer->assignEmployees($octWorkspace->payrollPeriod, [$opsEmp->id]);
        $octAttendance = PayrollAttendance::where('payroll_period_id', $octWorkspace->payrollPeriod->id)
            ->where('employee_id', $opsEmp->id)
            ->firstOrFail();
        $octAttendance->update([
            'total_bongkar' => 12,
            'total_absen' => 3,
            'grand_total_absen' => 3,
        ]);
        PayrollRecord::where('payroll_period_id', $octWorkspace->payrollPeriod->id)
            ->where('employee_id', $opsEmp->id)
            ->update(['bonus' => 350000.00, 'net_salary' => 3100000.00, 'payment_status' => 'paid']);

        // Explicitly select employees for November
        $result = $initializer->assignEmployees(
            $novWorkspace->payrollPeriod,
            [$staffEmp->id, $opsEmp->id, $boronganEmp->id, $inactiveEmp->id]
        );

        // Inactive employee excluded; borongan goes to BoronganSummary; 2 regular employees get Attendance/Payroll/THR
        $this->assertSame(2, $result['attendances']);
        $this->assertSame(62, $result['attendance_days']); // 2 * 31 cycle days
        $this->assertSame(2, $result['payroll_records']);
        $this->assertSame(2, $result['thr_records']);
        $this->assertSame(1, $result['borongan_summaries']);

        // Verify November Ops Employee has empty/null operational fields (did NOT copy October)
        $novAttendance = PayrollAttendance::where('payroll_period_id', $novWorkspace->payrollPeriod->id)
            ->where('employee_id', $opsEmp->id)
            ->firstOrFail();
        $this->assertNull($novAttendance->total_bongkar);
        $this->assertNull($novAttendance->total_absen);
        $this->assertNull($novAttendance->previous_accumulated_absen);
        $this->assertSame(31, $novAttendance->days()->count());
        $this->assertNull($novAttendance->days()->first()->bongkar);

        $novPayroll = PayrollRecord::where('payroll_period_id', $novWorkspace->payrollPeriod->id)
            ->where('employee_id', $opsEmp->id)
            ->firstOrFail();
        $this->assertNull($novPayroll->bonus);
        $this->assertNull($novPayroll->net_salary);
        $this->assertSame(PayrollRecord::PAYMENT_UNPAID, $novPayroll->payment_status);

        // Calling assignEmployees again must be strictly idempotent
        $repeatResult = $initializer->assignEmployees($novWorkspace->payrollPeriod, [$staffEmp->id, $opsEmp->id, $boronganEmp->id]);
        $this->assertSame(0, array_sum($repeatResult));
    }

    public function test_historical_salary_preservation_and_soft_delete_protection(): void
    {
        $this->actingAs($this->owner);

        $opYear = $this->createYearWithWorkspacesAndPayroll(2027);
        $janWorkspace = MonthlyWorkspace::where('year_id', $opYear->id)->where('month', 1)->firstOrFail();

        $employee = PayrollEmployee::create([
            'employee_code' => 'EMP-HIST',
            'name' => 'Karyawan Historis',
            'role_type' => PayrollEmployee::ROLE_OPERASIONAL,
            'base_salary' => 3000000.00,
            'is_active' => true,
        ]);

        app(PayrollWorkspaceInitializer::class)->assignEmployees($janWorkspace->payrollPeriod, [$employee->id]);

        $janRecord = PayrollRecord::where('payroll_period_id', $janWorkspace->payrollPeriod->id)
            ->where('employee_id', $employee->id)
            ->firstOrFail();
        $janRecord->update(['net_salary' => 3200000.00, 'payment_status' => 'paid', 'paid_at' => now()]);

        // Updating employee's future master salary must NOT mutate January historical payroll record
        $employee->update(['base_salary' => 3600000.00]);
        $janRecord->refresh();
        $this->assertSame('3000000.00', $janRecord->base_salary);
        $this->assertSame('3200000.00', $janRecord->net_salary);

        // Soft deleting employee preserves all historical records and resolves relation via withTrashed
        $employee->delete();
        $this->assertSoftDeleted('payroll_employees', ['id' => $employee->id]);
        $this->assertNotNull($janRecord->fresh()->employee);
        $this->assertSame('Karyawan Historis', $janRecord->fresh()->employee->name);

        // Hard forceDelete must fail due to RESTRICT foreign key on historical records
        $this->expectException(QueryException::class);
        $employee->forceDelete();
    }

    public function test_duplicate_periods_duplicate_employee_entries_and_cross_year_contamination_are_blocked(): void
    {
        $this->actingAs($this->owner);

        $year2027 = $this->createYearWithWorkspacesAndPayroll(2027);
        $year2028 = $this->createYearWithWorkspacesAndPayroll(2028);

        $jan2027 = MonthlyWorkspace::where('year_id', $year2027->id)->where('month', 1)->firstOrFail();

        // 1. Duplicate PayrollPeriod for the same MonthlyWorkspace must fail
        try {
            PayrollPeriod::create([
                'operational_year_id' => $year2027->id,
                'monthly_workspace_id' => $jan2027->id,
            ]);
            $this->fail('Duplicate payroll period for same monthly workspace should be rejected.');
        } catch (QueryException $e) {
            $this->assertTrue(true);
        }

        // 2. Duplicate employee record within same period must fail
        $emp = PayrollEmployee::create([
            'employee_code' => 'EMP-UNIQ',
            'name' => 'Karyawan Unik',
            'role_type' => PayrollEmployee::ROLE_OPERASIONAL,
        ]);
        PayrollRecord::create(['payroll_period_id' => $jan2027->payrollPeriod->id, 'employee_id' => $emp->id]);
        try {
            PayrollRecord::create(['payroll_period_id' => $jan2027->payrollPeriod->id, 'employee_id' => $emp->id]);
            $this->fail('Duplicate payroll_records row for same period and employee should be rejected.');
        } catch (QueryException $e) {
            $this->assertTrue(true);
        }

        // 3. Cross-year mismatch must fail
        $jan2028 = MonthlyWorkspace::where('year_id', $year2028->id)->where('month', 1)->firstOrFail();
        $jan2028->payrollPeriod->delete();

        $this->expectException(InvalidArgumentException::class);
        PayrollPeriod::create([
            'operational_year_id' => $year2027->id, // Wrong year!
            'monthly_workspace_id' => $jan2028->id,
        ]);
    }

    public function test_attendance_and_borongan_recalculation_and_year_deletion_isolation(): void
    {
        $this->actingAs($this->owner);

        $year2027 = $this->createYearWithWorkspacesAndPayroll(2027);
        $year2028 = $this->createYearWithWorkspacesAndPayroll(2028);

        $emp = PayrollEmployee::create([
            'employee_code' => 'EMP-CALC',
            'name' => 'Operator Produksi',
            'role_type' => PayrollEmployee::ROLE_OPERASIONAL,
            'base_salary' => 2500000.00,
        ]);

        $jan2027 = MonthlyWorkspace::where('year_id', $year2027->id)->where('month', 1)->firstOrFail();
        $jan2028 = MonthlyWorkspace::where('year_id', $year2028->id)->where('month', 1)->firstOrFail();

        $initializer = app(PayrollWorkspaceInitializer::class);
        $initializer->assignEmployees($jan2027->payrollPeriod, [$emp->id]);
        $initializer->assignEmployees($jan2028->payrollPeriod, [$emp->id]);

        // Verify Attendance recalculation
        $att = PayrollAttendance::where('payroll_period_id', $jan2027->payrollPeriod->id)->firstOrFail();
        $att->days()->where('day_number', 1)->update(['bongkar' => 2, 'muat' => 1, 'lembur' => 1]);
        $att->days()->where('day_number', 2)->update(['absen' => 1]);
        $att->recalculateTotals();
        $this->assertSame(2, $att->total_bongkar);
        $this->assertSame(1, $att->total_muat);
        $this->assertSame(1, $att->total_lembur);
        $this->assertSame(1, $att->total_absen);
        $this->assertSame(3, $att->net_productivity); // (2+1+1) - 1 = 3

        // Verify Borongan batch recalculation
        $batch = PayrollBoronganBatch::create([
            'payroll_period_id' => $jan2027->payrollPeriod->id,
            'date_label' => '1 Jan',
            'raw_material_kg' => 100.00,
            'rate_per_kg' => 1650.00,
            'sort_order' => 1,
        ]);
        PayrollBoronganItem::create([
            'borongan_batch_id' => $batch->id,
            'worker_name' => 'Pekerja A',
            'raw_material_kg' => 50.00,
            'fillet_yield_kg' => 20.00,
            'rate_per_kg' => 1650.00,
            'wage_rupiah' => 33000.00,
            'yield_percentage' => 40.00,
        ]);
        $batch->recalculateTotals();
        $this->assertSame('50.00', $batch->total_assigned_bahan_kg);
        $this->assertSame('20.00', $batch->total_yield_hasil_kg);
        $this->assertSame('33000.00', $batch->total_rupiah);
        $this->assertSame('20.00', $batch->yield_percentage);

        // Delete 2027 via controller and verify 2028 + PayrollEmployee remain untouched
        $this->delete(route('company.years.destroy', $year2027->id))->assertRedirect();

        $this->assertDatabaseMissing('operational_years', ['id' => $year2027->id]);
        $this->assertDatabaseMissing('payroll_periods', ['operational_year_id' => $year2027->id]);
        $this->assertDatabaseMissing('payroll_borongan_batches', ['id' => $batch->id]);

        // 2028 payroll and master employee persist intact
        $this->assertSame(12, $year2028->payrollPeriods()->count());
        $this->assertDatabaseHas('payroll_employees', ['id' => $emp->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('payroll_records', ['payroll_period_id' => $jan2028->payrollPeriod->id, 'employee_id' => $emp->id]);
    }
}
