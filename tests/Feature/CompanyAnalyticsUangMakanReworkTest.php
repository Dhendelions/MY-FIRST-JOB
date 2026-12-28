<?php

namespace Tests\Feature;

use App\Models\FisheriesGroup;
use App\Models\MealAllowanceEntry;
use App\Models\MealAllowanceTable;
use App\Models\MonthlyWorkspace;
use App\Models\OperationalYear;
use App\Models\SpreadsheetCell;
use App\Models\User;
use App\Services\CompanyAnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CompanyAnalyticsUangMakanReworkTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();

        $this->owner = User::create([
            'name' => 'Owner Rework',
            'email' => 'owner_rework@test.com',
            'password' => bcrypt('password'),
            'role' => 'owner',
            'role_title' => 'Owner',
            'is_active' => true,
        ]);

        $this->admin = User::create([
            'name' => 'Admin Rework',
            'email' => 'admin_rework@test.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'role_title' => 'Admin',
            'is_active' => true,
        ]);
    }

    public function test_analytics_removed_elements_six_tabs_unified_filter_and_summary_uang_makan_render_correctly(): void
    {
        $year = OperationalYear::create([
            'year' => 2028,
            'is_active' => true,
            'is_archived' => false,
            'created_by' => $this->owner->id,
        ]);

        for ($m = 1; $m <= 12; $m++) {
            $name = MonthlyWorkspace::getMonthName($m);
            $group = FisheriesGroup::create([
                'name' => "{$name} 2028",
                'category' => 'Bulanan',
                'invite_code' => "AN2028{$m}",
                'created_by' => $this->owner->id,
                'operational_year' => 2028,
                'operational_month' => $m,
            ]);
            MonthlyWorkspace::create([
                'year_id' => $year->id,
                'month' => $m,
                'name' => $name,
                'group_id' => $group->id,
                'status' => 'active',
            ]);
        }

        $res = $this->actingAs($this->owner)
            ->get(route('company.analytics', ['tab' => 'overview', 'year' => 2028]));
        $res->assertOk();

        // 1. Removed elements
        $res->assertDontSee('Portal Eksekutif');
        $res->assertDontSee('Owner Only');
        $res->assertDontSee('Buka Ruang Kerja 2028');
        $res->assertDontSee('12 Siklus Bulanan');
        $res->assertDontSee('>Dasbor</a>', false);

        // 2. Clean header + 6 pill tabs + unified active filter
        $res->assertSee('Analitik Perusahaan');
        $res->assertSee('1. Ringkasan');
        $res->assertSee('2. Analitik Keuangan');
        $res->assertSee('3. Analitik Operasional');
        $res->assertSee('4. Analitik Payroll');
        $res->assertSee('5. Uang Makan');
        $res->assertSee('6. Komparasi Tahunan');
        $res->assertSee('Aktif: 2028 • Semua Bulan');

        // 3. Uang Makan section integrated on Ringkasan + Payroll & Produksi consistency
        $res->assertSee('Ringkasan Uang Makan — Setahun Penuh 2028');
        $res->assertSee('Tercatat terpisah dari biaya operasional Analisa &amp; gaji pokok untuk mencegah penghitungan ganda.', false);
        $res->assertSee('Buka Analitik Uang Makan →');
        $res->assertSee('Buka Analitik Payroll →');

        // Month filter shows quick reset button
        $monthFiltered = $this->actingAs($this->owner)
            ->get(route('company.analytics', ['tab' => 'overview', 'year' => 2028, 'month' => 3]));
        $monthFiltered->assertOk();
        $monthFiltered->assertSee('Aktif: 2028 • Maret');
        $monthFiltered->assertSee('Reset ke Semua Bulan');
    }

    public function test_uang_makan_analytics_calculations_mom_drawer_export_and_anti_double_counting(): void
    {
        $year = OperationalYear::create([
            'year' => 2028,
            'is_active' => true,
            'is_archived' => false,
            'created_by' => $this->owner->id,
        ]);

        $workspaces = [];
        for ($m = 1; $m <= 3; $m++) {
            $name = MonthlyWorkspace::getMonthName($m);
            $group = FisheriesGroup::create([
                'name' => "{$name} 2028",
                'category' => 'Bulanan',
                'invite_code' => "UM2028{$m}",
                'created_by' => $this->owner->id,
                'operational_year' => 2028,
                'operational_month' => $m,
            ]);
            $mw = MonthlyWorkspace::create([
                'year_id' => $year->id,
                'month' => $m,
                'name' => $name,
                'group_id' => $group->id,
                'status' => 'active',
            ]);
            $workspaces[$m] = [$mw, $group];
        }

        // Januari: Analisa Margin 10.000.000, Cost 2.000.000, Meal Allowance 500.000 (2 items, 2 dates)
        [$mwJan, $grpJan] = $workspaces[1];
        $rankJan = $grpJan->sheets()->create(['name' => 'Rank', 'category' => 'rank', 'monthly_workspace_id' => $mwJan->id]);
        $colC = $rankJan->columns()->create(['letter' => 'C', 'title' => 'Total', 'sort_order' => 3, 'width' => 140]);
        foreach ([2 => 15000000, 3 => 5000000, 4 => 10000000, 5 => 2000000, 6 => 0, 7 => 8000000] as $rNum => $val) {
            $r = $rankJan->rows()->create(['sort_order' => $rNum]);
            SpreadsheetCell::create(['row_id' => $r->id, 'column_id' => $colC->id, 'value' => (string) $val, 'version' => 1]);
        }

        $tblJan = MealAllowanceTable::create(['monthly_workspace_id' => $mwJan->id, 'position' => 1, 'row_count' => 10]);
        MealAllowanceEntry::create([
            'monthly_workspace_id' => $mwJan->id, 'meal_allowance_table_id' => $tblJan->id, 'row_number' => 1,
            'purchase_date' => '05/01/2028', 'item_name' => 'Beras 25kg', 'quantity_kg' => '25 kg', 'price' => 350000,
        ]);
        MealAllowanceEntry::create([
            'monthly_workspace_id' => $mwJan->id, 'meal_allowance_table_id' => $tblJan->id, 'row_number' => 2,
            'purchase_date' => '06/01/2028', 'item_name' => 'Lauk & Sayur', 'quantity_kg' => '10 kg', 'price' => 150000,
        ]);

        // Februari: Meal Allowance 750.000 (MoM vs Jan = +50.0%)
        [$mwFeb] = $workspaces[2];
        $tblFeb = MealAllowanceTable::create(['monthly_workspace_id' => $mwFeb->id, 'position' => 1, 'row_count' => 10]);
        MealAllowanceEntry::create([
            'monthly_workspace_id' => $mwFeb->id, 'meal_allowance_table_id' => $tblFeb->id, 'row_number' => 1,
            'purchase_date' => '10/02/2028', 'item_name' => 'Catering Tim', 'quantity_kg' => '30', 'price' => 750000,
        ]);

        // Maret remains empty -> "Rp 0 — Belum ada catatan", Status = "Draft"

        $service = app(CompanyAnalyticsService::class);
        $overview = $service->getCompanyOverview(2028, null, $this->owner);

        // Net profit preserves exact Rank formula: Margin (10M) - Cost (2M) - Payroll (0) = 8M;
        // Uang Makan (1.25M) is tracked separately without altering Rank Net Profit!
        $this->assertEquals(1250000.0, $overview['financial_summary']['total_meal_allowance']);
        $this->assertEquals(2000000.0, $overview['financial_summary']['total_cost']);
        $this->assertEquals(8000000.0, $overview['financial_summary']['total_nett']);
        $this->assertEquals(6750000.0, $overview['financial_summary']['total_nett_after_meal_allowance']);
        $this->assertEquals(1250000.0, $overview['meal_allowance_overview']['total_amount']);
        $this->assertEquals(625000.0, $overview['meal_allowance_overview']['average_per_month']);
        $this->assertEquals('Februari', $overview['meal_allowance_overview']['highest_month']['name']);
        $this->assertEquals('Januari', $overview['meal_allowance_overview']['lowest_month']['name']);

        $mealTab = $service->getMealAllowanceAnalytics($year, null, $this->owner);
        $this->assertEquals(1250000.0, $mealTab['summary']['total_amount']);
        $this->assertEquals(625000.0, $mealTab['summary']['average_per_month']);
        $this->assertEquals(750000.0, $mealTab['summary']['peak_month_amount']);
        $this->assertEquals('Februari', $mealTab['summary']['peak_month_name']);
        $this->assertEquals(3, $mealTab['summary']['total_entries_count']);
        $this->assertEquals(50.0, $mealTab['monthly_recap'][1]['mom_pct']);
        $this->assertSame('Tercatat', $mealTab['monthly_recap'][0]['status']);
        $this->assertSame('Draft', $mealTab['monthly_recap'][2]['status']);
        $this->assertCount(2, $mealTab['monthly_recap'][0]['entries']);

        // Render Tab 5 Uang Makan HTML
        $resp = $this->actingAs($this->owner)
            ->get(route('company.analytics', ['tab' => 'meal_allowance', 'year' => 2028]));
        $resp->assertOk()
            ->assertSee('Analitik &amp; Rekap Uang Makan', false)
            ->assertSee('1.250.000')
            ->assertSee('Beras 25kg')
            ->assertSee('Catering Tim')
            ->assertSee('Rp 0 — Belum ada catatan')
            ->assertSee('Total Tahunan');

        // Owner can download Recap XLSX
        $exportResp = $this->actingAs($this->owner)
            ->get(route('company.analytics.meal-allowance.export', ['year' => 2028]));
        $exportResp->assertOk();
        $this->assertStringContainsString('spreadsheetml', (string) $exportResp->headers->get('content-type'));

        // Admin is forbidden from Tab 5 & Recap Export
        $this->actingAs($this->admin)
            ->get(route('company.analytics', ['tab' => 'meal_allowance', 'year' => 2028]))
            ->assertForbidden();
        $this->actingAs($this->admin)
            ->get(route('company.analytics.meal-allowance.export', ['year' => 2028]))
            ->assertForbidden();
    }
}
