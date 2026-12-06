<?php

namespace Tests\Feature;

use App\Livewire\PayrollWorkspace;
use App\Models\CompanyActivityLog;
use App\Models\FisheriesGroup;
use App\Models\GroupMember;
use App\Models\MonthlyWorkspace;
use App\Models\OperationalYear;
use App\Models\PayrollAttendance;
use App\Models\PayrollBoronganBatch;
use App\Models\PayrollEmployee;
use App\Models\PayrollRecord;
use App\Models\PayrollThrRecord;
use App\Models\User;
use App\Services\Payroll\PayrollAttendanceService;
use App\Services\Payroll\PayrollBoronganService;
use App\Services\Payroll\PayrollCalculationService;
use App\Services\Payroll\PayrollEmployeeService;
use App\Services\Payroll\PayrollThrService;
use App\Services\PayrollWorkspaceInitializer;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PayrollSecurityAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $admin;
    private OperationalYear $year2027;
    private MonthlyWorkspace $nov2027;
    private MonthlyWorkspace $oct2027;
    private PayrollEmployee $employee;
    private PayrollRecord $novRecord;
    private PayrollAttendance $novAttendance;
    private PayrollThrRecord $novThr;
    private PayrollBoronganBatch $novBatch;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::create([
            'name' => 'Pemilik Perusahaan',
            'email' => 'owner_sec@test.com',
            'password' => bcrypt('password'),
            'role' => 'owner',
            'role_title' => 'Owner',
            'is_active' => true,
        ]);

        $this->admin = User::create([
            'name' => 'Admin Operasional',
            'email' => 'admin_sec@test.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'role_title' => 'Admin',
            'is_active' => true,
        ]);

        $this->year2027 = OperationalYear::create([
            'year' => 2027,
            'is_active' => true,
            'is_archived' => false,
            'created_by' => $this->owner->id,
            'password' => bcrypt('YearPass2027'),
        ]);

        for ($month = 1; $month <= 12; $month++) {
            $monthName = MonthlyWorkspace::getMonthName($month);
            $group = FisheriesGroup::create([
                'name' => "{$monthName} 2027",
                'category' => 'Bulanan',
                'location' => 'Utama',
                'pond_count' => 5,
                'invite_code' => FisheriesGroup::generateInviteCode('OPS'),
                'created_by' => $this->owner->id,
                'operational_year' => 2027,
                'operational_month' => $month,
            ]);

            GroupMember::create(['group_id' => $group->id, 'user_id' => $this->owner->id, 'role' => 'owner', 'status' => 'Aktif', 'joined_at' => now()]);
            GroupMember::create(['group_id' => $group->id, 'user_id' => $this->admin->id, 'role' => 'admin', 'status' => 'Aktif', 'joined_at' => now()]);
            $group->initializeStandardSheets();

            MonthlyWorkspace::create([
                'year_id' => $this->year2027->id,
                'month' => $month,
                'name' => $monthName,
                'group_id' => $group->id,
                'status' => 'active',
            ]);
        }

        app(PayrollWorkspaceInitializer::class)->initializeYearPeriods($this->year2027);
        $this->oct2027 = MonthlyWorkspace::where('year_id', $this->year2027->id)->where('month', 10)->firstOrFail();
        $this->nov2027 = MonthlyWorkspace::where('year_id', $this->year2027->id)->where('month', 11)->firstOrFail();

        // Seed confidential payroll data as Owner
        $this->actingAs($this->owner);
        $this->employee = app(PayrollEmployeeService::class)->create([
            'employee_code' => 'CONF-01',
            'name' => 'Rahasia Karyawan',
            'role_type' => 'operasional',
            'base_salary' => 4750000,
            'reference_base_salary' => 4500000,
        ]);

        app(PayrollWorkspaceInitializer::class)->assignEmployees($this->nov2027->payrollPeriod, [$this->employee->id]);
        $this->novRecord = PayrollRecord::where('payroll_period_id', $this->nov2027->payrollPeriod->id)
            ->where('employee_id', $this->employee->id)
            ->firstOrFail();
        $this->novAttendance = PayrollAttendance::where('payroll_period_id', $this->nov2027->payrollPeriod->id)
            ->where('employee_id', $this->employee->id)
            ->firstOrFail();
        $this->novThr = PayrollThrRecord::where('payroll_period_id', $this->nov2027->payrollPeriod->id)
            ->where('employee_id', $this->employee->id)
            ->firstOrFail();

        app(PayrollCalculationService::class)->updatePayrollInputs($this->novRecord, ['bonus' => 750000]);
        app(PayrollCalculationService::class)->updatePaymentStatus($this->novRecord, 'paid');
        app(PayrollThrService::class)->updateThrRecord($this->novThr, ['service_months' => 12, 'thr_amount' => 4750000]);
        $this->novBatch = app(PayrollBoronganService::class)->createBatch($this->nov2027->payrollPeriod, [
            'date_label' => '2 Nop',
            'raw_material_kg' => 120,
        ]);
    }

    public function test_admin_navigation_and_html_never_expose_payroll_or_confidential_compensation(): void
    {
        $this->actingAs($this->admin);

        // Dashboard clears year session auth (by design), so check Dashboard first before unlocking 2027
        $dashboardResp = $this->get(route('dashboard'));
        $dashboardResp->assertOk();
        $dashboardResp->assertDontSee('Rahasia Karyawan');
        $dashboardResp->assertDontSee('Buka Payroll');
        $dashboardResp->assertDontSee('/payroll/');

        $this->post(route('company.year.unlock', 2027), ['password' => 'YearPass2027'])->assertRedirect();

        // Year page, Month Selection page, Analisa workspace must hide ALL Payroll UI & data
        $pages = [
            $this->get(route('company.year', 2027)),
            $this->get(route('company.month', [2027, 11])),
            $this->get(route('company.workspace', [2027, 11, 'Analisa'])),
            $this->get(route('company.workspace', [2027, 11, 'Cost'])),
        ];

        foreach ($pages as $resp) {
            $resp->assertOk();
            $resp->assertDontSee('Rahasia Karyawan');
            $resp->assertDontSee('4750000');
            $resp->assertDontSee('4.750.000');
            $resp->assertDontSee('750000');
            $resp->assertDontSee('750.000');
            $resp->assertDontSee('Buka Payroll');
            $resp->assertDontSee('Ke Payroll');
            $resp->assertDontSee('/payroll/');
        }

        // Verify existing Analisa permissions remain intact for Admin
        $this->get(route('company.workspace', [2027, 11, 'Analisa']))
            ->assertOk()
            ->assertDontSee('Akses Lembar Kerja Dibatasi');
    }

    public function test_admin_is_strictly_denied_403_across_all_payroll_web_api_export_and_analytics_endpoints(): void
    {
        $this->actingAs($this->admin);
        $this->post(route('company.year.unlock', 2027), ['password' => 'YearPass2027'])->assertRedirect();

        // 1. Web workspace & tabs
        foreach (['absensi', 'borongan', 'payroll', 'thr'] as $tab) {
            $this->get(route('payroll.workspace', [2027, 11, $tab]))->assertForbidden();
        }

        // 2. Analytics endpoints (Payroll Analytics & Company Analytics)
        $this->getJson(route('payroll.analytics'))->assertForbidden();
        $this->getJson(route('payroll.analytics', [2027]))->assertForbidden();
        $this->getJson(route('company.analytics'))->assertForbidden();
        $this->getJson(route('company.yearly-comparison'))->assertForbidden();
        $this->get(route('company.activity-logs.index'))->assertForbidden();

        // 3. Export endpoint
        $this->get(route('payroll.export', [2027, 11]))->assertForbidden();

        // 4. All API GET / POST / PUT / DELETE endpoints
        $this->getJson(route('payroll.employees.index'))->assertForbidden();
        $this->postJson(route('payroll.employees.store'), ['name' => 'X', 'role_type' => 'operasional'])->assertForbidden();
        $this->putJson(route('payroll.employees.update', $this->employee->id), ['name' => 'Hacked'])->assertForbidden();
        $this->deleteJson(route('payroll.employees.destroy', $this->employee->id))->assertForbidden();

        $this->getJson(route('payroll.periods.show', [2027, 11]))->assertForbidden();
        $this->postJson(route('payroll.periods.assign-employees', [2027, 11]), ['employee_ids' => [$this->employee->id]])->assertForbidden();
        $this->postJson(route('payroll.periods.recalculate', [2027, 11]))->assertForbidden();
        $this->getJson(route('payroll.periods.formula-audit', [2027, 11]))->assertForbidden();

        $this->getJson(route('payroll.absensi.show', [2027, 11]))->assertForbidden();
        $this->putJson(route('payroll.absensi.update-day', [$this->novAttendance->id, 1]), ['bongkar' => 999])->assertForbidden();
        $this->putJson(route('payroll.absensi.update-prior-absen', $this->novAttendance->id), ['previous_accumulated_absen' => 10])->assertForbidden();

        $this->getJson(route('payroll.borongan.show', [2027, 11]))->assertForbidden();
        $this->postJson(route('payroll.borongan.batches.store', [2027, 11]), ['date_label' => '3 Nop'])->assertForbidden();
        $this->putJson(route('payroll.borongan.batches.update', $this->novBatch->id), ['raw_material_kg' => 999])->assertForbidden();
        $this->deleteJson(route('payroll.borongan.batches.destroy', $this->novBatch->id))->assertForbidden();
        $this->putJson(route('payroll.borongan.items.upsert', $this->novBatch->id), ['worker_name' => 'B Har', 'fillet_yield_kg' => 50])->assertForbidden();
        $this->putJson(route('payroll.borongan.reconciliation.update', [2027, 11]), ['worker_name' => 'B Har', 'paid_wage' => 100])->assertForbidden();

        $this->getJson(route('payroll.records.index', [2027, 11]))->assertForbidden();
        $this->putJson(route('payroll.records.update', $this->novRecord->id), ['base_salary' => 9999999])->assertForbidden();
        $this->putJson(route('payroll.records.payment-status', $this->novRecord->id), ['payment_status' => 'unpaid'])->assertForbidden();

        $this->getJson(route('payroll.thr.index', [2027, 11]))->assertForbidden();
        $this->putJson(route('payroll.thr.update', $this->novThr->id), ['thr_amount' => 1])->assertForbidden();

        // Confirm ZERO unauthorized DB mutations occurred
        $this->assertSame('Rahasia Karyawan', $this->employee->fresh()->name);
        $this->assertSame('4750000.00', $this->novRecord->fresh()->base_salary);
        $this->assertSame('paid', $this->novRecord->fresh()->payment_status);
        $this->assertSame('4750000.00', $this->novThr->fresh()->thr_amount);
        $this->assertDatabaseHas('payroll_borongan_batches', ['id' => $this->novBatch->id]);
    }

    public function test_admin_cannot_access_livewire_payroll_component_or_actions_and_cross_period_tampering_is_blocked(): void
    {
        // Admin invoking Livewire PayrollWorkspace directly must receive 403
        $this->actingAs($this->admin);
        Livewire::test(PayrollWorkspace::class, ['periodId' => $this->nov2027->payrollPeriod->id])
            ->assertForbidden();

        // Owner inside October 2027 cannot mutate November 2027 record via cross-period ID injection
        $this->actingAs($this->owner);
        $octComponent = Livewire::test(PayrollWorkspace::class, ['periodId' => $this->oct2027->payrollPeriod->id]);

        $octComponent->call('saveBatch', [
            ['type' => 'payroll_record', 'record_id' => $this->novRecord->id, 'field' => 'bonus', 'value' => '1'],
        ])->assertDispatched('payroll-save-error');
        $this->assertSame('750000.00', $this->novRecord->fresh()->bonus);
    }

    public function test_revoking_owner_role_or_deactivating_immediately_denies_payroll_access(): void
    {
        // Initially Owner has full access
        $this->actingAs($this->owner);
        $this->get(route('payroll.workspace', [2027, 11, 'payroll']))->assertOk();
        $this->getJson(route('payroll.analytics', [2027]))
            ->assertOk()
            ->assertJsonPath('data.months.10.thr_total', '4750000.00');

        // Revoke Owner role in DB while session remains authenticated (simulating stale frontend/session)
        $this->owner->role = 'admin';
        $this->owner->save();

        // Subsequent protected requests MUST fail with 403 immediately
        $this->get(route('payroll.workspace', [2027, 11, 'payroll']))->assertForbidden();
        $this->getJson(route('payroll.records.index', [2027, 11]))->assertForbidden();
        $this->getJson(route('payroll.analytics', [2027]))->assertForbidden();
        $this->get(route('payroll.export', [2027, 11]))->assertForbidden();

        Livewire::test(PayrollWorkspace::class, ['periodId' => $this->nov2027->payrollPeriod->id])
            ->assertForbidden();

        // Restore Owner role, then deactivate account -> still 403
        $this->owner->role = 'owner';
        $this->owner->is_active = false;
        $this->owner->save();

        $this->get(route('payroll.workspace', [2027, 11, 'payroll']))->assertForbidden();
        $this->getJson(route('payroll.employees.index'))->assertForbidden();
    }

    public function test_sensitive_payroll_actions_log_to_company_activity_without_exposing_salary_amounts(): void
    {
        $this->actingAs($this->owner);
        $this->get(route('payroll.export', [2027, 11]))->assertOk();

        $logs = CompanyActivityLog::where('action', 'like', 'payroll_%')->get();
        $this->assertGreaterThanOrEqual(4, $logs->count());

        $actions = $logs->pluck('action')->all();
        $this->assertContains('payroll_employee_created', $actions);
        $this->assertContains('payroll_record_updated', $actions);
        $this->assertContains('payroll_payment_status_updated', $actions);
        $this->assertContains('payroll_thr_record_updated', $actions);
        $this->assertContains('payroll_exported', $actions);

        // Strictly verify NO general company_activity_logs row leaks raw salary, bonus, or THR numbers
        foreach ($logs as $log) {
            $serialized = json_encode($log->toArray());
            $this->assertStringNotContainsString('4750000', $serialized);
            $this->assertStringNotContainsString('4500000', $serialized);
            $this->assertStringNotContainsString('750000', $serialized);
        }
    }
}
