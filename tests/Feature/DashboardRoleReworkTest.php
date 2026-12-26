<?php

namespace Tests\Feature;

use App\Models\OperationalYear;
use App\Models\PayrollEmployee;
use App\Models\PayrollPeriod;
use App\Models\SpreadsheetCell;
use App\Models\User;
use App\Services\CompanyAnalyticsService;
use App\Services\CompanyWorkspaceInitializer;
use App\Services\Payroll\PayrollCalculationService;
use App\Services\PayrollWorkspaceInitializer;
use Database\Seeders\CompanyWorkspaceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DashboardRoleReworkTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $admin;
    private User $inactiveAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::create([
            'name' => 'Owner Dadhen',
            'email' => 'owner@dadhen.test',
            'password' => Hash::make('secret123'),
            'role' => 'owner',
            'is_active' => true,
        ]);

        $this->admin = User::create([
            'name' => 'Admin Operasional',
            'email' => 'admin@dadhen.test',
            'password' => Hash::make('secret123'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->inactiveAdmin = User::create([
            'name' => 'Admin Nonaktif',
            'email' => 'inactive@dadhen.test',
            'password' => Hash::make('secret123'),
            'role' => 'admin',
            'is_active' => false,
        ]);
    }

    private function seedAnalisaRankValues(OperationalYear $year, float $omset, float $rm, float $cost, float $rankPayroll = 0.0): void
    {
        $jan = $year->monthlyWorkspaces()->where('month', 1)->firstOrFail();
        $rank = $jan->group->sheets()->where('name', 'Rank')->firstOrFail();
        $colC = $rank->columns()->where('letter', 'C')->firstOrFail();

        $margin = $omset - $rm;
        $nett = $margin - $cost - $rankPayroll;

        $rowMap = [
            2 => $omset,
            3 => $rm,
            4 => $margin,
            5 => $cost,
            6 => $rankPayroll,
            7 => $nett,
        ];

        foreach ($rowMap as $sortOrder => $val) {
            $row = $rank->rows()->where('sort_order', $sortOrder)->firstOrFail();
            SpreadsheetCell::updateOrCreate(
                ['row_id' => $row->id, 'column_id' => $colC->id],
                ['value' => (string) $val, 'formula' => null]
            );
        }

        CompanyAnalyticsService::invalidateCache($year->id);
    }

    public function test_removed_elements_are_gone_and_fixed_collapse_and_add_year_controls_render(): void
    {
        $year2026 = app(CompanyWorkspaceInitializer::class)->provisionYear((int) date('Y'), $this->owner->id, false);

        $response = $this->actingAs($this->owner)->get(route('dashboard'));
        $response->assertOk();

        // All 7 red-marked elements removed from Dashboard
        $response->assertDontSee('Dasbor Dokumen');
        $response->assertDontSee('Kolaborasi Aktif');
        $response->assertDontSee('Portal Eksekutif');
        $response->assertDontSee('>Hubungkan Rekan<', false);
        $response->assertDontSee('Struktur pembukuan terpusat:');
        $response->assertDontSee('>Perusahaan<', false);
        $response->assertDontSee('Sistem Terpusat');
        $response->assertDontSee('12 Bulan Operasional');
        $response->assertDontSee('x-text="kpis.period_label"', false);

        // Quick-action & Workspace header "Analitik" and "Pengguna" buttons removed
        // (sidebar links 'Analitik Perusahaan' and 'Manajemen Pengguna' remain intact)
        $content = $response->getContent();
        $this->assertSame(0, preg_match('/<span>\s*Analitik\s*<\/span>/', $content));
        $this->assertSame(0, preg_match('/<span>\s*Pengguna\s*<\/span>/', $content));
        $response->assertSee('Analitik Perusahaan');
        $response->assertSee('Manajemen Pengguna');

        // Preserved greeting + workspace overview + improved yellow-marked buttons
        $response->assertSee('Halo, Owner Dadhen!');
        $response->assertSee('Ruang Kerja Perusahaan Dadhen Mandiri');
        $response->assertSee('Ruang Kerja ' . $year2026->year);
        $response->assertSee('aria-label="Toggle sidebar desktop"', false);
        $response->assertSee('aria-label="Toggle navigasi"', false);
        $response->assertSee('Tambah Tahun');
        $response->assertDontSee('+ Tambah Tahun');
    }

    public function test_owner_sees_four_real_database_kpis_matching_analisa_and_cost_formulas_without_double_counting(): void
    {
        $currentYear = (int) date('Y');
        $year = app(CompanyWorkspaceInitializer::class)->provisionYear($currentYear, $this->owner->id, false);
        $year->load('monthlyWorkspaces.group.sheets');

        // Empty initial state before any Analisa / Cost / Payroll transactions
        $emptyResp = $this->actingAs($this->owner)->get(route('dashboard'));
        $emptyResp->assertOk();
        $emptyResp->assertSee('Omzet Tahun Ini');
        $emptyResp->assertSee('Total Pengeluaran Tahun Ini');
        $emptyResp->assertSee('Laba Tahun Ini');
        $emptyResp->assertSee('Rekan Tim Aktif');
        $emptyResp->assertSee('Belum tersedia');
        $emptyResp->assertSee('2 Orang'); // $this->owner + $this->admin are both active; $this->inactiveAdmin excluded

        // Populate Analisa/Rank (Omset 100M, RM 60M => Margin 40M, Cost 10M, stale/legacy Rank!C6 5M)
        // AND record Payroll module salary of 8M in Jan -> single source of truth must use 8M (NOT 8M + 5M)
        $this->seedAnalisaRankValues($year, 100000000, 60000000, 10000000, 5000000);

        $jan = $year->monthlyWorkspaces()->where('month', 1)->firstOrFail();
        $period = PayrollPeriod::firstOrCreate(
            ['monthly_workspace_id' => $jan->id],
            [
                'operational_year_id' => $year->id,
                'cut_off_start_date' => "{$currentYear}-01-01",
                'cut_off_end_date' => "{$currentYear}-01-31",
                'calendar_days' => 31,
                'work_days' => 26,
                'status' => 'open',
            ]
        );
        $emp = PayrollEmployee::create([
            'name' => 'Pegawai Aktif 1',
            'role_type' => 'operasional',
            'base_salary' => 8000000,
            'is_active' => true,
        ]);
        app(PayrollWorkspaceInitializer::class)->assignEmployees($period, [$emp->id]);
        $rec = $period->records()->where('employee_id', $emp->id)->firstOrFail();
        app(PayrollCalculationService::class)->updatePayrollInputs($rec, ['base_salary' => 8000000]);

        // Expected real DB KPIs:
        // Omzet = Rp 100.000.000
        // Pengeluaran = RM (60M) + Cost (10M) + Payroll (8M) = Rp 78.000.000 (Rank!C6 5M NOT double-counted)
        // Laba (Margin - Cost - Payroll) = 40M - 10M - 8M = Rp 22.000.000
        // Rekan Tim Aktif = 2 Orang (Owner aktif + Admin aktif)
        $resp = $this->actingAs($this->owner)->get(route('dashboard'));
        $resp->assertOk();
        $resp->assertSee('Rp 100.000.000');
        $resp->assertSee('Rp 78.000.000');
        $resp->assertSee('Rp 22.000.000');
        $resp->assertSee('2 Orang');

        // JSON KPI endpoint returns exact values for Owner
        $jsonResp = $this->actingAs($this->owner)->getJson(route('dashboard.owner-kpis'));
        $jsonResp->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.omzet.value', 100000000)
            ->assertJsonPath('data.pengeluaran.value', 78000000)
            ->assertJsonPath('data.laba.value', 22000000)
            ->assertJsonPath('data.rekan_tim.count', 2);
    }

    public function test_admin_and_non_owner_never_see_old_cards_or_sensitive_financial_kpis_and_get_403_on_kpi_endpoint(): void
    {
        $currentYear = (int) date('Y');
        $year = app(CompanyWorkspaceInitializer::class)->provisionYear($currentYear, $this->owner->id, false);
        $this->seedAnalisaRankValues($year, 150000000, 90000000, 15000000, 0);

        // Even if a user was stored with 'karyawan' or 'member' in DB, User accessor normalizes to non-owner
        $member = User::create([
            'name' => 'Anggota Staf',
            'email' => 'member@dadhen.test',
            'password' => Hash::make('secret123'),
            'role' => 'karyawan',
            'is_active' => true,
        ]);

        foreach ([$this->admin, $member] as $nonOwner) {
            $resp = $this->actingAs($nonOwner)->get(route('dashboard'));
            $resp->assertOk();

            // Greeting and company workspaces remain visible (for allowed permissions)
            $resp->assertSee('Halo, ' . $nonOwner->name . '!');
            $resp->assertSee('Ruang Kerja Perusahaan Dadhen Mandiri');

            // Neither old 4 dark-blue cards nor Owner financial KPIs nor sensitive numbers leak into HTML
            $resp->assertDontSee('Ruang Kerja Tim');
            $resp->assertDontSee('Lembar Spreadsheet');
            $resp->assertDontSee('Sel Data Tercatat');
            $resp->assertDontSee('>Rekan Terhubung<', false);
            $resp->assertDontSee('Omzet Tahun Ini');
            $resp->assertDontSee('Total Pengeluaran Tahun Ini');
            $resp->assertDontSee('Laba Tahun Ini');
            $resp->assertDontSee('Rekan Tim Aktif');
            $resp->assertDontSee('150.000.000');
            $resp->assertDontSee('105.000.000');
            $resp->assertDontSee('45.000.000');
            $resp->assertDontSee(route('dashboard.owner-kpis'), false);

            // Direct access to Owner KPI API endpoint must be denied 403
            $this->actingAs($nonOwner)->getJson(route('dashboard.owner-kpis'))->assertForbidden();
        }
    }

    public function test_2024_and_2025_are_excluded_from_initializer_and_safely_removed_while_preserving_other_years(): void
    {
        $initializer = app(CompanyWorkspaceInitializer::class);

        // 2026+ initialization creates only 2026, never 2024 or 2025
        $this->seed(CompanyWorkspaceSeeder::class);
        $this->assertDatabaseMissing('operational_years', ['year' => 2024]);
        $this->assertDatabaseMissing('operational_years', ['year' => 2025]);
        $this->assertDatabaseHas('operational_years', ['year' => 2026]);

        // Also provision 2027 & 2028 + legacy 2024/2025, then execute the removal migration
        $initializer->provisionYear(2027, $this->owner->id, false);
        $initializer->provisionYear(2028, $this->owner->id, false);
        $initializer->provisionYear(2024, $this->owner->id, false);
        $initializer->provisionYear(2025, $this->owner->id, false);

        $migration = require base_path('database/migrations/2026_12_25_000001_remove_legacy_2024_2025_operational_years.php');
        $migration->up();

        $this->assertDatabaseMissing('operational_years', ['year' => 2024]);
        $this->assertDatabaseMissing('operational_years', ['year' => 2025]);
        $this->assertDatabaseHas('operational_years', ['year' => 2026]);
        $this->assertDatabaseHas('operational_years', ['year' => 2027]);
        $this->assertDatabaseHas('operational_years', ['year' => 2028]);

        $resp = $this->actingAs($this->owner)->get(route('dashboard'));
        $resp->assertOk();
        $resp->assertDontSee('Ruang Kerja 2024');
        $resp->assertDontSee('Ruang Kerja 2025');
        $resp->assertDontSee('Tahun 2024');
        $resp->assertDontSee('Tahun 2025');
        $resp->assertSee('Ruang Kerja 2026');
        $resp->assertSee('Ruang Kerja 2027');
        $resp->assertSee('Ruang Kerja 2028');
    }

    public function test_owner_can_create_new_operational_year_via_tambah_tahun_route(): void
    {
        $resp = $this->actingAs($this->owner)->post(route('company.years.store'), [
            'year' => 2029,
        ]);

        $resp->assertRedirect();
        $this->assertDatabaseHas('operational_years', ['year' => 2029]);
        $year2029 = OperationalYear::where('year', 2029)->firstOrFail();
        $this->assertSame(12, $year2029->monthlyWorkspaces()->count());

        $this->actingAs($this->admin)->post(route('company.years.store'), ['year' => 2030])->assertForbidden();
    }
}
