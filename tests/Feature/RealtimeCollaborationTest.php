<?php

namespace Tests\Feature;

use App\Events\AnalisaCellSaved;
use App\Events\AnalisaStructureUpdated;
use App\Events\MealAllowanceUpdated;
use App\Events\PayrollPeriodUpdated;
use App\Livewire\MealAllowanceWorkspace;
use App\Livewire\PayrollWorkspace;
use App\Livewire\SpreadsheetWorksheet;
use App\Models\FisheriesGroup;
use App\Models\GroupMember;
use App\Models\MealAllowanceEntry;
use App\Models\MealAllowanceTable;
use App\Models\MonthlyWorkspace;
use App\Models\OperationalYear;
use App\Models\PayrollEmployee;
use App\Models\PayrollPeriod;
use App\Models\PayrollRecord;
use App\Models\SpreadsheetCell;
use App\Models\SpreadsheetSheet;
use App\Models\User;
use App\Services\PayrollWorkspaceInitializer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Tests\TestCase;

class RealtimeCollaborationTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $owner2;
    private User $admin;
    private User $outsiderAdmin;
    private OperationalYear $opYear;
    private MonthlyWorkspace $monthWs;
    private FisheriesGroup $group;
    private PayrollPeriod $payrollPeriod;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        $this->owner = User::create([
            'name' => 'Dheni Owner',
            'email' => 'rt-owner1@example.test',
            'password' => bcrypt('password'),
            'role' => 'owner',
            'role_title' => 'Owner',
            'is_active' => true,
        ]);

        $this->owner2 = User::create([
            'name' => 'Co-Owner Budi',
            'email' => 'rt-owner2@example.test',
            'password' => bcrypt('password'),
            'role' => 'owner',
            'role_title' => 'Owner',
            'is_active' => true,
        ]);

        $this->admin = User::create([
            'name' => 'Admin Siti',
            'email' => 'rt-admin@example.test',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'role_title' => 'Admin',
            'is_active' => true,
        ]);

        $this->outsiderAdmin = User::create([
            'name' => 'Admin Luar',
            'email' => 'rt-outsider@example.test',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'role_title' => 'Admin',
            'is_active' => true,
        ]);

        $this->opYear = OperationalYear::create([
            'year' => 2028,
            'is_active' => true,
            'is_archived' => false,
            'created_by' => $this->owner->id,
            'password' => bcrypt('YearPass2028'),
        ]);

        $this->group = FisheriesGroup::create([
            'name' => 'Januari 2028',
            'category' => 'Bulanan',
            'invite_code' => 'RT-2028-01',
            'location' => 'Utama',
            'password' => bcrypt('GroupPass2028'),
            'created_by' => $this->owner->id,
            'operational_year' => 2028,
            'operational_month' => 1,
        ]);

        GroupMember::create([
            'group_id' => $this->group->id,
            'user_id' => $this->owner->id,
            'role' => 'leader',
            'status' => 'Aktif',
        ]);
        GroupMember::create([
            'group_id' => $this->group->id,
            'user_id' => $this->admin->id,
            'role' => 'admin',
            'status' => 'Aktif',
        ]);

        $this->monthWs = MonthlyWorkspace::create([
            'year_id' => $this->opYear->id,
            'month' => 1,
            'name' => 'Januari',
            'group_id' => $this->group->id,
            'status' => 'active',
        ]);

        foreach (['Analisa', 'Cost', 'Margin', 'Pendukung', 'Rank'] as $idx => $sheetName) {
            $sheet = SpreadsheetSheet::create([
                'group_id' => $this->group->id,
                'monthly_workspace_id' => $this->monthWs->id,
                'name' => $sheetName,
                'category' => strtolower($sheetName),
                'metadata' => ['identity_color' => SpreadsheetSheet::cyclicIdentityColorKey($idx)],
            ]);
            $sheet->initializeBlankGrid();
        }

        $this->payrollPeriod = app(PayrollWorkspaceInitializer::class)->initializePeriod($this->monthWs);
    }

    public function test_broadcast_channel_authorization_for_analisa_payroll_and_uang_makan(): void
    {
        config()->set('broadcasting.default', 'reverb');
        config()->set('broadcasting.connections.reverb.key', 'test-reverb-key');
        config()->set('broadcasting.connections.reverb.secret', 'test-reverb-secret');
        config()->set('broadcasting.connections.reverb.app_id', '999999');
        Broadcast::forgetDrivers();
        require base_path('routes/channels.php');

        $analisaSheet = $this->group->sheets()->where('name', 'Analisa')->firstOrFail();
        $rankSheet = $this->group->sheets()->where('name', 'Rank')->firstOrFail();

        // 1. Owner is authorized on all three presence channels
        $this->actingAs($this->owner)
            ->postJson('/broadcasting/auth', [
                'channel_name' => 'presence-analisa.sheet.' . $analisaSheet->id,
                'socket_id' => '1001.2002',
            ])
            ->assertOk()
            ->assertJsonStructure(['auth', 'channel_data']);

        $this->actingAs($this->owner)
            ->postJson('/broadcasting/auth', [
                'channel_name' => 'presence-payroll.period.' . $this->payrollPeriod->id,
                'socket_id' => '1001.2003',
            ])
            ->assertOk()
            ->assertJsonStructure(['auth', 'channel_data']);

        $this->actingAs($this->owner)
            ->postJson('/broadcasting/auth', [
                'channel_name' => 'presence-meal-allowance.workspace.' . $this->monthWs->id,
                'socket_id' => '1001.2004',
            ])
            ->assertOk()
            ->assertJsonStructure(['auth', 'channel_data']);

        // 2. Admin WITHOUT unlocked passwords is denied on Analisa & Uang Makan
        $this->actingAs($this->admin)
            ->postJson('/broadcasting/auth', [
                'channel_name' => 'presence-analisa.sheet.' . $analisaSheet->id,
                'socket_id' => '1002.2001',
            ])
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->postJson('/broadcasting/auth', [
                'channel_name' => 'presence-meal-allowance.workspace.' . $this->monthWs->id,
                'socket_id' => '1002.2002',
            ])
            ->assertForbidden();

        // 3. Unlock year for Admin via real unlock endpoint
        $this->actingAs($this->admin)
            ->postJson(route('company.year.unlock', $this->opYear->year), ['password' => 'YearPass2028'])
            ->assertOk();

        // Unlocked Admin member can subscribe to Analisa (non-restricted) and Uang Makan
        $this->postJson('/broadcasting/auth', [
            'channel_name' => 'presence-analisa.sheet.' . $analisaSheet->id,
            'socket_id' => '1002.2003',
        ])->assertOk();

        $this->postJson('/broadcasting/auth', [
            'channel_name' => 'presence-meal-allowance.workspace.' . $this->monthWs->id,
            'socket_id' => '1002.2004',
        ])->assertOk();

        // Admin cannot access restricted sheets (e.g. Rank) or Payroll even when unlocked
        $this->postJson('/broadcasting/auth', [
            'channel_name' => 'presence-analisa.sheet.' . $rankSheet->id,
            'socket_id' => '1002.2005',
        ])->assertForbidden();

        $this->postJson('/broadcasting/auth', [
            'channel_name' => 'presence-payroll.period.' . $this->payrollPeriod->id,
            'socket_id' => '1002.2006',
        ])->assertForbidden();

        // 4. Outsider admin is denied everywhere
        $this->actingAs($this->outsiderAdmin)
            ->postJson('/broadcasting/auth', [
                'channel_name' => 'presence-analisa.sheet.' . $analisaSheet->id,
                'socket_id' => '1003.2001',
            ])
            ->assertForbidden();

        // 5. Inactive owner is denied on Payroll
        $this->owner2->update(['is_active' => false]);
        $this->actingAs($this->owner2)
            ->postJson('/broadcasting/auth', [
                'channel_name' => 'presence-payroll.period.' . $this->payrollPeriod->id,
                'socket_id' => '1004.2001',
            ])
            ->assertForbidden();
    }

    public function test_analisa_cell_save_broadcasts_and_prevents_concurrent_overwrite(): void
    {
        Event::fake([AnalisaCellSaved::class, AnalisaStructureUpdated::class]);

        $sheet = $this->group->sheets()->where('name', 'Analisa')->firstOrFail();
        $row = $sheet->rows()->orderBy('sort_order')->firstOrFail();
        $col = $sheet->columns()->orderBy('sort_order')->firstOrFail();

        $this->actingAs($this->admin);
        $this->opYear->unlockForUser($this->admin->id);

        // Initial seed write (version 1)
        $this->postJson('/spreadsheet/cell', [
            'row_id' => $row->id,
            'column_id' => $col->id,
            'value' => '100',
            'expected_version' => 0,
        ])->assertOk();

        // Owner updates cell from version 1 -> version 2
        $this->actingAs($this->owner);
        $response = $this->postJson('/spreadsheet/cell', [
            'row_id' => $row->id,
            'column_id' => $col->id,
            'value' => '250000',
            'expected_version' => 1,
        ])->assertOk();

        $response->assertJsonPath('cell.version', 2);

        Event::assertDispatched(AnalisaCellSaved::class, function (AnalisaCellSaved $event) use ($sheet, $row, $col) {
            return $event->sheetId === $sheet->id
                && $event->rowId === $row->id
                && $event->colId === $col->id
                && $event->val === '250000'
                && $event->version === 2
                && $event->editor['id'] === $this->owner->id;
        });

        // Admin still holds stale expected_version=1 -> must get 409 Conflict, NOT overwrite 250000!
        $this->actingAs($this->admin)
            ->postJson(route('company.year.unlock', $this->opYear->year), ['password' => 'YearPass2028'])
            ->assertOk();

        $this->actingAs($this->admin)->postJson('/spreadsheet/cell', [
            'row_id' => $row->id,
            'column_id' => $col->id,
            'value' => '999999',
            'expected_version' => 1,
        ])->assertStatus(409)
            ->assertJsonPath('conflict', true)
            ->assertJsonPath('cell.value', '250000');

        $stored = SpreadsheetCell::where('row_id', $row->id)->where('column_id', $col->id)->firstOrFail();
        $this->assertSame('250000', $stored->value);
        $this->assertSame(2, (int) $stored->version);

        // Livewire structural update broadcasts AnalisaStructureUpdated
        Livewire::actingAs($this->owner)
            ->test(SpreadsheetWorksheet::class, ['sheet' => $sheet])
            ->call('addRow');

        Event::assertDispatched(AnalisaStructureUpdated::class, function (AnalisaStructureUpdated $event) use ($sheet) {
            return $event->sheetId === $sheet->id && $event->action === 'row_added';
        });
    }

    public function test_payroll_save_batch_broadcasts_and_rejects_stale_concurrent_edit(): void
    {
        Event::fake([PayrollPeriodUpdated::class]);

        $employee = PayrollEmployee::create([
            'name' => 'Budi Santoso',
            'department' => 'Produksi',
            'role_type' => PayrollEmployee::ROLE_OPERASIONAL,
            'base_salary' => 3000000,
            'is_active' => true,
            'sort_order' => 1,
        ]);
        app(PayrollWorkspaceInitializer::class)->assignEmployees($this->payrollPeriod, [$employee->id]);

        $record = PayrollRecord::where('payroll_period_id', $this->payrollPeriod->id)
            ->where('employee_id', $employee->id)
            ->firstOrFail();

        $collabKey = 'pr_bonus_' . $record->id;

        // Owner 1 saves bonus with expected_version = 0 -> version becomes 1
        $comp1 = Livewire::actingAs($this->owner)
            ->test(PayrollWorkspace::class, ['periodId' => $this->payrollPeriod->id])
            ->call('saveBatch', [[
                'type' => 'payroll_record',
                'record_id' => $record->id,
                'field' => 'bonus',
                'value' => '750000',
                'collab_key' => $collabKey,
                'dom_sig' => 'payroll:tbody:0:3',
                'expected_version' => 0,
            ]]);

        $comp1->assertReturned(function ($result) use ($collabKey) {
            return ($result['status'] ?? null) === 'ok'
                && ($result['versions'][$collabKey] ?? null) === 1;
        });

        Event::assertDispatched(PayrollPeriodUpdated::class, function (PayrollPeriodUpdated $event) use ($collabKey) {
            return $event->periodId === $this->payrollPeriod->id
                && ($event->versions[$collabKey] ?? null) === 1
                && $event->editor['id'] === $this->owner->id;
        });

        // Owner 2 submits with stale expected_version = 0 -> must return conflict and preserve 750000
        $comp2 = Livewire::actingAs($this->owner2)
            ->test(PayrollWorkspace::class, ['periodId' => $this->payrollPeriod->id])
            ->call('saveBatch', [[
                'type' => 'payroll_record',
                'record_id' => $record->id,
                'field' => 'bonus',
                'value' => '111111',
                'collab_key' => $collabKey,
                'dom_sig' => 'payroll:tbody:0:3',
                'expected_version' => 0,
            ]]);

        $comp2->assertReturned(function ($result) use ($collabKey) {
            return ($result['status'] ?? null) === 'conflict'
                && ($result['conflict_key'] ?? null) === $collabKey
                && ($result['current_version'] ?? null) === 1;
        })->assertDispatched('payroll-conflict');

        $record->refresh();
        $this->assertEquals(750000.0, (float) $record->bonus);
        $this->assertDatabaseHas('company_activity_logs', [
            'user_id' => $this->owner->id,
            'action' => 'payroll_record_updated',
        ]);
        $this->assertSame(1, \App\Models\CompanyActivityLog::where('action', 'payroll_record_updated')->count());
    }

    public function test_meal_allowance_save_broadcasts_and_prevents_concurrent_overwrite(): void
    {
        Event::fake([MealAllowanceUpdated::class]);

        // Load once so table exists
        $comp1 = Livewire::actingAs($this->owner)
            ->test(MealAllowanceWorkspace::class, ['monthlyWorkspaceId' => $this->monthWs->id]);

        $table = MealAllowanceTable::where('monthly_workspace_id', $this->monthWs->id)->firstOrFail();

        // Owner saves D2 price with expectedVersion = 0
        $comp1->call('saveCell', 0, 'price', '45000', $table->id, 0)
            ->assertReturned(true)
            ->assertSet('total', 45000.0);

        Event::assertDispatched(MealAllowanceUpdated::class, function (MealAllowanceUpdated $event) use ($table) {
            return $event->workspaceId === $this->monthWs->id
                && $event->tableId === $table->id
                && $event->action === 'cell_saved'
                && $event->coord === 'D2'
                && $event->value === '45000.00'
                && $event->version === 1
                && $event->editor['id'] === $this->owner->id;
        });

        // Second unlocked Admin submits stale expectedVersion = 0 -> rejected without overwrite!
        $this->actingAs($this->admin);
        $this->opYear->unlockForUser($this->admin->id);

        $comp2 = Livewire::actingAs($this->admin)
            ->test(MealAllowanceWorkspace::class, ['monthlyWorkspaceId' => $this->monthWs->id])
            ->call('saveCell', 0, 'price', '99000', $table->id, 0)
            ->assertReturned(false)
            ->assertDispatched('meal-allowance-conflict');

        $entry = MealAllowanceEntry::where('meal_allowance_table_id', $table->id)->where('row_number', 1)->firstOrFail();
        $this->assertSame('45000.00', (string) $entry->price);

        // Adding a row broadcasts MealAllowanceUpdated row_added
        Livewire::actingAs($this->owner)
            ->test(MealAllowanceWorkspace::class, ['monthlyWorkspaceId' => $this->monthWs->id])
            ->call('addRow', $table->id);

        Event::assertDispatched(MealAllowanceUpdated::class, function (MealAllowanceUpdated $event) {
            return $event->workspaceId === $this->monthWs->id && $event->action === 'row_added';
        });

        Livewire::actingAs($this->owner)
            ->test(MealAllowanceWorkspace::class, ['monthlyWorkspaceId' => $this->monthWs->id])
            ->call('deleteRow', 0, $table->id);
        Event::assertDispatched(MealAllowanceUpdated::class, function (MealAllowanceUpdated $event) use ($table) {
            return $event->workspaceId === $this->monthWs->id
                && $event->tableId === $table->id
                && $event->action === 'row_deleted'
                && $event->editor['id'] === $this->owner->id;
        });
        $this->assertDatabaseMissing('meal_allowance_entries', [
            'meal_allowance_table_id' => $table->id,
            'row_number' => 1,
        ]);
    }

    public function test_views_inject_reverb_echo_client_without_exposing_secret(): void
    {
        $analisaSheet = $this->group->sheets()->where('name', 'Analisa')->firstOrFail();

        $this->actingAs($this->owner);

        $this->get(route('group.workspace', [$this->group->id, $analisaSheet->id]))
            ->assertOk()
            ->assertSee('window.__REVERB_CONFIG__', false)
            ->assertSee('realtime-collab.js', false)
            ->assertSee('echo.iife.js', false)
            ->assertSee('pusher.min.js', false)
            ->assertDontSee((string) config('reverb.apps.apps.0.secret'));

        $this->get(route('payroll.workspace', [2028, 1, 'absensi']))
            ->assertOk()
            ->assertSee("payrollWorkspaceController(\$wire, false, {$this->payrollPeriod->id}, 'absensi'", false)
            ->assertSee('payroll.period.', false)
            ->assertSee('remoteTypingSummary', false);

        $this->get(route('meal-allowance.workspace', [2028, 1]))
            ->assertOk()
            ->assertSee("workspaceId: {$this->monthWs->id}", false)
            ->assertSee('meal-allowance.workspace.', false)
            ->assertSee('remoteTypingSummary', false);
    }
}
