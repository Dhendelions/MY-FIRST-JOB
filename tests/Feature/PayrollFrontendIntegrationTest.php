<?php

namespace Tests\Feature;

use App\Livewire\PayrollWorkspace;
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
use App\Services\PayrollWorkspaceInitializer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class PayrollFrontendIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::create([
            'name' => 'Owner Frontend',
            'email' => 'owner_fe@test.com',
            'password' => bcrypt('password'),
            'role' => 'owner',
            'role_title' => 'Owner',
        ]);

        $this->admin = User::create([
            'name' => 'Admin Frontend',
            'email' => 'admin_fe@test.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'role_title' => 'Admin',
        ]);
    }

    private function createYearWithAnalisaAndPayroll(int $year, ?string $yearPassword = null): OperationalYear
    {
        $opYear = OperationalYear::create([
            'year' => $year,
            'is_active' => true,
            'is_archived' => false,
            'created_by' => $this->owner->id,
            'password' => $yearPassword ? bcrypt($yearPassword) : null,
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

            GroupMember::create(['group_id' => $group->id, 'user_id' => $this->owner->id, 'role' => 'owner', 'status' => 'Aktif', 'joined_at' => now()]);
            GroupMember::create(['group_id' => $group->id, 'user_id' => $this->admin->id, 'role' => 'admin', 'status' => 'Aktif', 'joined_at' => now()]);

            $group->initializeStandardSheets();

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

    public function test_monthly_spreadsheet_selection_page_displays_balanced_analisa_and_payroll_cards(): void
    {
        $this->createYearWithAnalisaAndPayroll(2027, 'Secret2027');

        // Owner sees both Analisa (blue) and Payroll (green) cards
        $resp = $this->actingAs($this->owner)->get(route('company.month', [2027, 11]));
        $resp->assertOk();
        $resp->assertSee('Analisa');
        $resp->assertSee('Manajemen operasional dan pembukuan produksi.');
        $resp->assertSee('Buka Analisa');
        $resp->assertSee('Payroll');
        $resp->assertSee('Manajemen absensi, borongan, dan penggajian karyawan.');
        $resp->assertSee('Absensi');
        $resp->assertSee('Borongan');
        $resp->assertSee('THR');
        $resp->assertSee('Buka Payroll');
        $resp->assertSee('4 Lembar Kerja');

        // Year overview page points "Buka Bulan" to monthly selection page
        $yearResp = $this->actingAs($this->owner)->get(route('company.year', 2027));
        $yearResp->assertOk();
        $yearResp->assertSee(route('company.month', [2027, 11]));

        // Admin unlocked for 2027 sees Analisa card and ZERO Payroll card/links in HTML (strict Prompt 5 hiding + 403)
        $this->actingAs($this->admin);
        $this->post(route('company.year.unlock', 2027), ['password' => 'Secret2027'])->assertRedirect();

        $adminMonth = $this->get(route('company.month', [2027, 11]));
        $adminMonth->assertOk();
        $adminMonth->assertSee('Buka Analisa');
        $adminMonth->assertDontSee('Buka Payroll');
        $adminMonth->assertDontSee('Kategori Penggajian');
        $adminMonth->assertDontSee(route('payroll.workspace', [2027, 11, 'absensi']));

        $this->get(route('payroll.workspace', [2027, 11, 'absensi']))->assertForbidden();
        $this->get(route('payroll.export', [2027, 11]))->assertForbidden();
    }

    public function test_payroll_workspace_empty_template_and_all_four_tabs_render_cleanly(): void
    {
        $this->createYearWithAnalisaAndPayroll(2027);
        $this->actingAs($this->owner);

        // Verify tab-specific preserved employee rosters, streamlined Analisa-matched chrome,
        // distinct bottom tab colors, Row-35 cap & resizable nav without "Sembunyikan Sidebar" button
        $absResp = $this->get(route('payroll.workspace', [2027, 11, 'absensi']));
        $absResp->assertOk();
        $absResp->assertSee('formula-bar-container');
        $absResp->assertSee('Backup Spreadsheet');
        $absResp->assertSee(route('company.workspace', [2027, 11]), false);
        $absResp->assertSee('Analisa');
        $absResp->assertSee('flushPending(true)', false);
        $absResp->assertSee('Memproses...');
        $absResp->assertSee('Tersimpan');
        $absResp->assertSee('bottom-tabs');
        $absResp->assertSee('startSidebarResize');
        // Removed header strip & bottom-right hint texts as requested
        $absResp->assertDontSee('Pilih / Tambah Karyawan');
        $absResp->assertDontSee('Maks. Baris 35');
        $absResp->assertDontSee('Sembunyikan Sidebar');

        // Verify Analisa workspace matches Payroll layout and exposes Owner-only Payroll button
        $analisaResp = $this->get(route('company.workspace', [2027, 11]));
        $analisaResp->assertOk();
        $analisaResp->assertSee('formula-bar-container');
        $analisaResp->assertSee(route('payroll.workspace', [2027, 11, 'absensi']), false);
        $analisaResp->assertSee('Payroll');
        $analisaResp->assertSee('navigateToWorkspace', false);
        $analisaResp->assertSee('Backup Spreadsheet');
        $analisaResp->assertSee('Memproses...');
        $analisaResp->assertSee('Tersimpan');
        $analisaResp->assertDontSee('Peran Anda:');
        $analisaResp->assertDontSee('Navigasi:');
        // Distinct tab colors on bottom-left sheet tabs + Topbar dynamic month/year heading
        $absResp->assertSee('November 2027');
        $absResp->assertDontSee('Dasbor Dokumen &amp; Spreadsheet', false);
        $absResp->assertSee('sheet-corner');
        $absResp->assertSee('sheet-letter');
        $absResp->assertSee('sheet-rownum');
        $absResp->assertSee('sheet-head-2');
        $absResp->assertSee('#0284C7', false);
        $absResp->assertSee('#FEF3C7', false);
        $absResp->assertSee('#D1FAE5', false);
        $absResp->assertSee('#EDE9FE', false);
        $absResp->assertSee('table-layout: fixed;', false);
        $absResp->assertSee('excel-grid-blank');
        $absResp->assertSee('Dewo');
        $absResp->assertSee('Orlando');
        $absResp->assertSee('wire:key="abs-slot-33"', false);
        $absResp->assertSee('wire:key="abs-slot-34"', false);
        $absResp->assertSee('wire:key="abs-slot-35"', false);
        $absResp->assertDontSee('wire:key="abs-slot-36"', false);

        $borResp = $this->get(route('payroll.workspace', [2027, 11, 'borongan']));
        $borResp->assertOk();
        $borResp->assertSee('sheet-head-3');
        $borResp->assertSee('excel-grid-blank');
        $this->assertMatchesRegularExpression('/class="[^"]*sheet-letter[^"]*"[^>]*>\s*Z\s*<\/th>/', $borResp->getContent());
        $borResp->assertSee('B Har');
        $borResp->assertSee('B Katri');
        $borResp->assertSee('Tika');
        $borResp->assertDontSee('wire:key="bor-slot-33"', false);

        $payResp = $this->get(route('payroll.workspace', [2027, 11, 'payroll']));
        $payResp->assertOk();
        $payResp->assertSee('Dian');
        $payResp->assertSee('Mas Yoyok');
        $payResp->assertSee('Dewo');
        $payResp->assertSee('left: 200px;', false);
        $payResp->assertSee('excel-grid-blank');
        $this->assertMatchesRegularExpression('/class="[^"]*sheet-letter[^"]*"[^>]*>\s*Z\s*<\/th>/', $payResp->getContent());
        $payResp->assertSee('wire:key="pay-ops-35"', false);
        $payResp->assertDontSee('wire:key="pay-ops-36"', false);

        $thrResp = $this->get(route('payroll.workspace', [2027, 11, 'thr']));
        $thrResp->assertOk();
        $thrResp->assertSee('Dewo');
        $thrResp->assertSee('excel-grid-blank');
        $this->assertMatchesRegularExpression('/class="[^"]*sheet-letter[^"]*"[^>]*>\s*Z\s*<\/th>/', $thrResp->getContent());
        $thrResp->assertSee('wire:key="thr-slot-35"', false);
        $thrResp->assertDontSee('wire:key="thr-slot-36"', false);
    }

    public function test_livewire_payroll_workspace_supports_employee_crud_batched_autosave_and_excel_export(): void
    {
        $year2027 = $this->createYearWithAnalisaAndPayroll(2027);
        $novPeriod = MonthlyWorkspace::where('year_id', $year2027->id)
            ->where('month', 11)
            ->firstOrFail()
            ->payrollPeriod;

        $this->actingAs($this->owner);

        $component = Livewire::test(PayrollWorkspace::class, [
            'periodId' => $novPeriod->id,
            'activeTab' => 'absensi',
        ]);

        // 1. Open modal & create master employee with auto-assign
        $component->call('openEmployeeModal')
            ->assertSet('showEmployeeModal', true)
            ->set('newEmpName', 'Karyawan Produksi Uji')
            ->set('newEmpCode', 'UJI-01')
            ->set('newEmpRole', 'operasional')
            ->set('newEmpSalary', '3100000')
            ->set('newEmpRefSalary', '3000000')
            ->set('newEmpAutoAssign', true)
            ->call('createMasterEmployee')
            ->assertSee('Karyawan Produksi Uji');

        $emp = PayrollEmployee::where('employee_code', 'UJI-01')->firstOrFail();
        $att = PayrollAttendance::where('payroll_period_id', $novPeriod->id)
            ->where('employee_id', $emp->id)
            ->firstOrFail();
        $payrollRec = PayrollRecord::where('payroll_period_id', $novPeriod->id)
            ->where('employee_id', $emp->id)
            ->firstOrFail();
        $thrRec = PayrollThrRecord::where('payroll_period_id', $novPeriod->id)
            ->where('employee_id', $emp->id)
            ->firstOrFail();

        // 2. Create Borongan batch & run batched autosave across all 4 tabs
        $component->set('newBatchDateLabel', '2 Nop')
            ->set('newBatchRawMaterialKg', '100')
            ->call('createBoronganBatch');
        $batch = PayrollBoronganBatch::where('payroll_period_id', $novPeriod->id)->firstOrFail();

        $component->call('saveBatch', [
            ['type' => 'absensi_day', 'attendance_id' => $att->id, 'day_number' => 1, 'field' => 'bongkar', 'value' => '150000'],
            ['type' => 'absensi_day', 'attendance_id' => $att->id, 'day_number' => 2, 'field' => 'absen', 'value' => '50000'],
            ['type' => 'borongan_item', 'batch_id' => $batch->id, 'worker_name' => 'B Har', 'field' => 'raw_material_kg', 'value' => '100'],
            ['type' => 'borongan_item', 'batch_id' => $batch->id, 'worker_name' => 'B Har', 'field' => 'fillet_yield_kg', 'value' => '40'],
            ['type' => 'borongan_reconciliation', 'worker_name' => 'B Har', 'field' => 'paid_wage', 'value' => '66000'],
            ['type' => 'payroll_record', 'record_id' => $payrollRec->id, 'field' => 'bonus', 'value' => '250000'],
            ['type' => 'payroll_record', 'record_id' => $payrollRec->id, 'field' => 'payment_status', 'value' => 'paid'],
            ['type' => 'thr_record', 'thr_id' => $thrRec->id, 'field' => 'service_months', 'value' => '12'],
            ['type' => 'thr_record', 'thr_id' => $thrRec->id, 'field' => 'thr_amount', 'value' => '3100000'],
        ]);

        // Verify backend persistence and automatic cross-sheet recalculations:
        // Salary 3,100,000 + Bonus 250,000 + Bongkar 150,000 - Absen 50,000 = 3,450,000.00
        $payrollRec->refresh();
        $this->assertSame('3450000.00', $payrollRec->net_salary);
        $this->assertSame('100000.00', $payrollRec->salary_variance); // 3.1M - 3.0M
        $this->assertSame('paid', $payrollRec->payment_status);

        $thrRec->refresh();
        $this->assertSame('3100000.00', $thrRec->thr_amount);
        $this->assertSame(12, $thrRec->service_months);

        // Switch tabs in Livewire and assert calculated displays appear cleanly
        $component->call('switchTab', 'borongan')->assertSee('66.000');
        $component->call('switchTab', 'payroll')->assertSee('3.450.000');
        $component->call('switchTab', 'thr')->assertSee('3.100.000');

        // 3. Edit master salary -> historical November payroll record stays 3,100,000.00
        $component->call('editMasterEmployee', $emp->id)
            ->set('editEmpSalary', '4200000')
            ->call('updateMasterEmployee');
        $this->assertSame('3100000.00', $payrollRec->fresh()->base_salary);

        // 35 employee rows & slot-35 inline DB persistence without duplication
        $component->call('saveBatch', [
            ['type' => 'slot_ops', 'slot_order' => 35, 'field' => 'name', 'value' => 'Karyawan Slot 35'],
            ['type' => 'slot_ops', 'slot_order' => 35, 'field' => 'payroll_base_salary', 'value' => '2400000'],
            ['type' => 'slot_ops', 'slot_order' => 35, 'field' => 'thr_thr_amount', 'value' => '2400000'],
        ]);
        // Repeating edit on the same slot must update, never duplicate employees
        $component->call('saveBatch', [
            ['type' => 'slot_ops', 'slot_order' => 35, 'field' => 'payroll_bonus', 'value' => '100000'],
        ]);
        $this->assertSame(1, PayrollEmployee::where('name', 'Karyawan Slot 35')->count());
        $slot35Rec = PayrollRecord::where('payroll_period_id', $novPeriod->id)
            ->where('employee_group', 'operasional')
            ->where('row_order', 35)
            ->firstOrFail();
        $this->assertSame('2500000.00', $slot35Rec->net_salary);

        // 4. Test Excel (.xlsx) Export endpoint produces valid 4-sheet workbook with 35 employee slots
        $exportResp = $this->get(route('payroll.export', [2027, 11]));
        $exportResp->assertOk();
        $exportFile = $exportResp->getFile();
        $workbook = IOFactory::load($exportFile->getPathname());
        $this->assertSame(['Absensi', 'Borongan', 'Payroll', 'THR'], $workbook->getSheetNames());

        $absRow = $att->row_order + 2;
        $payRow = $payrollRec->row_order + 5;
        $thrRow = $thrRec->row_order + 1;

        $this->assertSame('Karyawan Produksi Uji', $workbook->getSheetByName('Absensi')->getCell("B{$absRow}")->getValue());
        $this->assertSame("=Absensi!B{$absRow}", $workbook->getSheetByName('Payroll')->getCell("B{$payRow}")->getValue());
        $this->assertSame(3100000, (int) $workbook->getSheetByName('THR')->getCell("E{$thrRow}")->getValue());

        // 35-employee-row verification across all 4 exported sheets
        $this->assertSame(35, (int) $workbook->getSheetByName('Absensi')->getCell('A37')->getValue());
        $this->assertSame('=SUM(FB3:FB37)', $workbook->getSheetByName('Absensi')->getCell('FB38')->getValue());
        $this->assertSame('Karyawan Slot 35', $workbook->getSheetByName('Absensi')->getCell('B37')->getValue());
        $this->assertSame('Total', $workbook->getSheetByName('Borongan')->getCell('A36')->getValue());
        $this->assertSame(35, (int) $workbook->getSheetByName('Payroll')->getCell('A40')->getValue());
        $this->assertSame('=SUM(C2:C40)', $workbook->getSheetByName('Payroll')->getCell('C41')->getValue());
        $this->assertSame(35, (int) $workbook->getSheetByName('THR')->getCell('A36')->getValue());
        $this->assertSame('=SUM(E2:E36)', $workbook->getSheetByName('THR')->getCell('E37')->getValue());
    }
}
