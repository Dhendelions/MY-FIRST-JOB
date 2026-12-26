<?php

namespace Tests\Feature;

use App\Models\CompanyActivityLog;
use App\Models\User;
use App\Services\CompanyWorkspaceInitializer;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UiUxLogicSystemReworkTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::create([
            'name' => 'Owner Utama',
            'email' => 'owner@dadhen.test',
            'password' => Hash::make('secret123'),
            'role' => 'owner',
            'is_active' => true,
        ]);
    }

    public function test_jaringan_rekan_tim_feature_is_completely_removed_without_breaking_routes(): void
    {
        $response = $this->actingAs($this->owner)->get(route('dashboard'));
        $response->assertOk();
        $response->assertDontSee('Jaringan Rekan Tim');
        $response->assertDontSee('modal-friend');
        $response->assertDontSee('/friends/search');
        $response->assertDontSee('/friends/list');

        // Profile page remains accessible without friendship UI
        $profileResp = $this->actingAs($this->owner)->get(route('users.profile', $this->owner->id));
        $profileResp->assertOk();
        $profileResp->assertDontSee('Tambah Rekan Tim');
        $profileResp->assertDontSee('friends.store');

        // Removed friend routes return 404/405
        $this->assertTrue(in_array($this->actingAs($this->owner)->get('/friends/search')->status(), [404, 405], true));
        $this->assertTrue(in_array($this->actingAs($this->owner)->get('/friends/list')->status(), [404, 405], true));
        $this->assertTrue(in_array($this->actingAs($this->owner)->post('/friends', ['friend_id' => 1])->status(), [404, 405], true));
    }

    public function test_user_management_ui_stats_role_sync_status_and_auto_filters(): void
    {
        $admin1 = User::create([
            'name' => 'Admin Pertama',
            'email' => 'admin1@dadhen.test',
            'password' => Hash::make('secret123'),
            'role' => 'admin',
            'is_active' => true,
        ]);
        $admin2 = User::create([
            'name' => 'Admin Kedua',
            'email' => 'admin2@dadhen.test',
            'whatsapp' => '08111222333',
            'password' => Hash::make('secret123'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        // Even if DB has stale/legacy role_title mismatch, stats rely strictly on authoritative current role
        DB::table('users')->where('id', $admin2->id)->update(['role_title' => 'Owner']);

        $page = $this->actingAs($this->owner)->get(route('company.users.index'));
        $page->assertOk();
        $page->assertDontSee('Manajemen Perusahaan');
        $page->assertDontSee('>Filter<', false);
        $page->assertDontSee('>Reset<', false);
        $page->assertDontSee('@click="openAddUser()"', false);

        $statsInitial = $page->viewData('stats');
        $this->assertSame([
            'total' => 3,
            'owners' => 1,
            'admins' => 2,
            'active' => 3,
            'inactive' => 0,
        ], $statsInitial);

        // Promote Admin 1 -> Owner => Owner becomes 2, Admin becomes 1
        $this->actingAs($this->owner)
            ->post(route('company.users.role', $admin1), ['role' => 'owner'])
            ->assertRedirect(route('company.users.index'));

        $afterPromote = $this->actingAs($this->owner)->get(route('company.users.index'))->viewData('stats');
        $this->assertSame([
            'total' => 3,
            'owners' => 2,
            'admins' => 1,
            'active' => 3,
            'inactive' => 0,
        ], $afterPromote);

        // Demote Admin 1 back -> Admin => Owner becomes 1, Admin becomes 2
        $this->actingAs($this->owner)
            ->post(route('company.users.role', $admin1), ['role' => 'admin'])
            ->assertRedirect(route('company.users.index'));

        $afterDemote = $this->actingAs($this->owner)->get(route('company.users.index'))->viewData('stats');
        $this->assertSame([
            'total' => 3,
            'owners' => 1,
            'admins' => 2,
            'active' => 3,
            'inactive' => 0,
        ], $afterDemote);

        // Deactivate Admin 2 -> Aktif becomes 2, Nonaktif becomes 1
        $this->actingAs($this->owner)
            ->post(route('company.users.toggle-status', $admin2))
            ->assertRedirect(route('company.users.index'));

        $afterDeactivate = $this->actingAs($this->owner)->get(route('company.users.index'))->viewData('stats');
        $this->assertSame([
            'total' => 3,
            'owners' => 1,
            'admins' => 2,
            'active' => 2,
            'inactive' => 1,
        ], $afterDeactivate);

        // Reactivate Admin 2 -> Aktif becomes 3, Nonaktif becomes 0
        $this->actingAs($this->owner)
            ->post(route('company.users.toggle-status', $admin2))
            ->assertRedirect(route('company.users.index'));

        $afterReactivate = $this->actingAs($this->owner)->get(route('company.users.index'))->viewData('stats');
        $this->assertSame(3, $afterReactivate['active']);
        $this->assertSame(0, $afterReactivate['inactive']);

        // AJAX partial auto-filtering (combined role + status + search)
        $ajaxRole = $this->actingAs($this->owner)
            ->getJson(route('company.users.index', ['role' => 'owner']));
        $ajaxRole->assertOk()
            ->assertJsonPath('stats.owners', 1);
        $this->assertStringContainsString('Owner Utama', $ajaxRole->json('table_html'));
        $this->assertStringNotContainsString('Admin Pertama', $ajaxRole->json('table_html'));

        $ajaxCombined = $this->actingAs($this->owner)
            ->getJson(route('company.users.index', ['role' => 'admin', 'status' => 'active', 'search' => '08111222333']));
        $ajaxCombined->assertOk();
        $this->assertStringContainsString('Admin Kedua', $ajaxCombined->json('table_html'));
        $this->assertStringNotContainsString('Admin Pertama', $ajaxCombined->json('table_html'));
    }

    public function test_activity_logs_ui_single_date_jakarta_boundary_and_auto_filters(): void
    {
        $appTz = config('app.timezone', 'Asia/Jakarta');

        // Log A: 2026-12-25 23:45 WIB (should NOT appear when filtering 2026-12-26)
        $dec25Late = Carbon::create(2026, 12, 25, 23, 45, 0, 'Asia/Jakarta')->setTimezone($appTz);
        // Log B: 2026-12-26 01:15 WIB (earliest morning on Dec 26 WIB; must NOT shift to Dec 25 in UTC)
        $dec26Early = Carbon::create(2026, 12, 26, 1, 15, 0, 'Asia/Jakarta')->setTimezone($appTz);
        // Log C: 2026-12-26 22:30 WIB
        $dec26Night = Carbon::create(2026, 12, 26, 22, 30, 0, 'Asia/Jakarta')->setTimezone($appTz);

        CompanyActivityLog::create([
            'user_id' => $this->owner->id,
            'user_name' => $this->owner->name,
            'action' => 'login',
            'description' => 'Aktivitas Malam 25 Desember',
            'created_at' => $dec25Late,
        ]);
        CompanyActivityLog::create([
            'user_id' => $this->owner->id,
            'user_name' => $this->owner->name,
            'action' => 'year_created',
            'description' => 'Aktivitas Dini Hari 26 Desember',
            'created_at' => $dec26Early,
        ]);
        CompanyActivityLog::create([
            'user_id' => $this->owner->id,
            'user_name' => $this->owner->name,
            'action' => 'user_updated',
            'description' => 'Aktivitas Malam 26 Desember',
            'created_at' => $dec26Night,
        ]);

        $page = $this->actingAs($this->owner)->get(route('company.activity-logs.index'));
        $page->assertOk();
        $page->assertSee('Log Aktivitas Perusahaan');
        $page->assertDontSee('Audit & Keamanan');
        $page->assertDontSee('name="date_from"', false);
        $page->assertDontSee('name="date_to"', false);
        $page->assertSee('name="date"', false);
        $page->assertDontSee('>Filter<', false);
        $page->assertDontSee('>Reset<', false);
        $page->assertSee('Aktivitas Malam 25 Desember');
        $page->assertSee('Aktivitas Dini Hari 26 Desember');

        // Single-date AJAX filter on 2026-12-26 in Asia/Jakarta
        $dec26Resp = $this->actingAs($this->owner)
            ->getJson(route('company.activity-logs.index', ['date' => '2026-12-26']));
        $dec26Resp->assertOk()
            ->assertJsonPath('selected_date_label', '26 Desember 2026');

        $html = $dec26Resp->json('table_html');
        $this->assertStringNotContainsString('Aktivitas Malam 25 Desember', $html);
        $this->assertStringContainsString('Aktivitas Dini Hari 26 Desember', $html);
        $this->assertStringContainsString('Aktivitas Malam 26 Desember', $html);

        // Audit logs remain intact and searchable together with action filter
        $actionSearchResp = $this->actingAs($this->owner)
            ->getJson(route('company.activity-logs.index', [
                'date' => '2026-12-26',
                'action' => 'year_created',
                'search' => 'Dini Hari',
            ]));
        $actionSearchResp->assertOk();
        $this->assertStringContainsString('Aktivitas Dini Hari 26 Desember', $actionSearchResp->json('table_html'));
        $this->assertStringNotContainsString('Aktivitas Malam 26 Desember', $actionSearchResp->json('table_html'));
    }

    public function test_homepage_rekan_tim_aktif_matches_user_management_active_count_including_owner_admin_and_members(): void
    {
        // Example from spec: 1 active Owner + 2 active Admins + 5 active Members + 1 inactive Member = 8 active, 9 total
        for ($i = 1; $i <= 2; $i++) {
            User::create([
                'name' => "Admin Aktif {$i}",
                'email' => "admin_aktif_{$i}@dadhen.test",
                'password' => Hash::make('secret123'),
                'role' => 'admin',
                'is_active' => true,
            ]);
        }

        for ($i = 1; $i <= 5; $i++) {
            User::create([
                'name' => "Karyawan Aktif {$i}",
                'email' => "karyawan_aktif_{$i}@dadhen.test",
                'password' => Hash::make('secret123'),
                'role' => 'karyawan',
                'is_active' => true,
            ]);
        }

        User::create([
            'name' => 'Karyawan Nonaktif',
            'email' => 'karyawan_nonaktif@dadhen.test',
            'password' => Hash::make('secret123'),
            'role' => 'karyawan',
            'is_active' => false,
        ]);

        $dashboard = $this->actingAs($this->owner)->get(route('dashboard'));
        $dashboard->assertOk();
        $dashboard->assertSee('8 Orang');

        $kpiJson = $this->actingAs($this->owner)->getJson(route('dashboard.owner-kpis'));
        $kpiJson->assertOk()
            ->assertJsonPath('data.rekan_tim.count', 8);

        $userStats = $this->actingAs($this->owner)->get(route('company.users.index'))->viewData('stats');
        $this->assertSame(9, $userStats['total']);
        $this->assertSame(8, $userStats['active']);
        $this->assertSame(1, $userStats['inactive']);
        $this->assertSame($userStats['active'], $kpiJson->json('data.rekan_tim.count'));
    }

    public function test_workspace_selection_month_cards_sidebar_toggle_and_buka_bulan_render_cleanly(): void
    {
        $year = app(CompanyWorkspaceInitializer::class)->provisionYear((int) date('Y'), $this->owner->id, false);

        // Month selection page: removed "Kembali ke Tahun", "Aktivitas Terakhir", topbar workspace pill,
        // breadcrumb bar, "Daftar Lembar Kerja" chips, count badges ("5 Lembar Kerja", "4 Lembar Kerja", "10 Baris"),
        // and "Struktur Lembar Kerja" / "1 baris TOTAL" box; cards use taller min-h-[260px] layout
        $monthResp = $this->actingAs($this->owner)->get(route('company.month', [$year->year, 1]));
        $monthResp->assertOk();
        $monthResp->assertDontSee('Kembali ke Tahun ' . $year->year);
        $monthResp->assertDontSee('Aktivitas Terakhir');
        $monthResp->assertDontSee('Ruang Kerja:');
        $monthResp->assertDontSee('>Dasbor</a>', false);
        $monthResp->assertDontSee('Daftar Lembar Kerja');
        $monthResp->assertDontSee('5 Lembar Kerja');
        $monthResp->assertDontSee('4 Lembar Kerja');
        $monthResp->assertDontSee('10 Baris');
        $monthResp->assertDontSee('10 input');
        $monthResp->assertDontSee('Struktur Lembar Kerja');
        $monthResp->assertDontSee('1 baris TOTAL');
        $monthResp->assertSee('min-h-[260px]', false);
        $monthResp->assertSee('Buka Analisa');
        $monthResp->assertSee('Buka Payroll');
        $monthResp->assertSee('Buka Uang Makan');

        // Sidebar toggle text + permanent navy styling
        $monthResp->assertSee('Tutup Navigasi');
        $monthResp->assertSee('Buka Navigasi');
        $monthResp->assertSee('btn-navy-permanent', false);

        // Year selection page:
        // - Breadcrumb "Dasbor / Ruang Kerja ..." removed
        // - Dasbor & Analitik action buttons beside Atur Password removed
        // - Small sheet labels (Analisa/Cost/Margin/Pendukung/Rank/Payroll) removed from month cards
        // - Neutral container & permanent navy button with click gradient on Buka Bulan
        $yearResp = $this->actingAs($this->owner)->get(route('company.year', $year->year));
        $yearResp->assertOk();
        $yearResp->assertSee('Buka Bulan Januari');
        $yearResp->assertSee('Atur Password');
        $yearResp->assertSee('btn-navy-permanent', false);
        $yearResp->assertDontSee('>Dasbor</a>', false);
        $yearResp->assertDontSee('btn-secondary-gradient text-xs font-bold">Dasbor</a>', false);
        $yearResp->assertDontSee(route('company.analytics', ['year' => $year->year]), false);
        $yearResp->assertDontSee('>Analitik</a>', false);
        $yearResp->assertDontSee('>Analisa</a>', false);
        $yearResp->assertDontSee('>Cost</a>', false);
        $yearResp->assertDontSee('>Margin</a>', false);
        $yearResp->assertDontSee('>Pendukung</a>', false);
        $yearResp->assertDontSee('>Rank</a>', false);
        $yearResp->assertDontSee('>Payroll</a>', false);
    }
}
