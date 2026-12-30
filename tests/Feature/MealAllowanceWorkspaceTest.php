<?php

namespace Tests\Feature;

use App\Events\MealAllowanceUpdated;
use App\Livewire\MealAllowanceWorkspace;
use App\Models\CompanyActivityLog;
use App\Models\FisheriesGroup;
use App\Models\MealAllowanceEntry;
use App\Models\MealAllowanceTable;
use App\Models\MonthlyWorkspace;
use App\Models\OperationalYear;
use App\Models\SpreadsheetActivity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Tests\TestCase;

class MealAllowanceWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_batch_save_commits_multiple_rows_once_without_duplicates_or_stale_overwrite(): void
    {
        $owner = User::create([
            'name' => 'Batch Meal Owner',
            'email' => 'batch-meal-owner@example.test',
            'password' => bcrypt('password'),
            'role' => 'owner',
        ]);
        $year = OperationalYear::create([
            'year' => 2028,
            'is_active' => true,
            'is_archived' => false,
            'created_by' => $owner->id,
        ]);
        $group = FisheriesGroup::create([
            'name' => 'Januari 2028 Batch',
            'category' => 'Bulanan',
            'invite_code' => 'MEAL-2028-BATCH',
            'location' => 'Utama',
            'created_by' => $owner->id,
            'operational_year' => 2028,
            'operational_month' => 1,
        ]);
        $workspace = MonthlyWorkspace::create([
            'year_id' => $year->id,
            'month' => 1,
            'name' => 'Januari',
            'group_id' => $group->id,
            'status' => 'active',
        ]);

        $this->actingAs($owner);
        $component = Livewire::test(MealAllowanceWorkspace::class, ['monthlyWorkspaceId' => $workspace->id]);
        $table = MealAllowanceTable::where('monthly_workspace_id', $workspace->id)->firstOrFail();
        $table->update(['row_count' => 120]);
        $component->call('loadRows');

        $changes = [
            ['index' => 0, 'field' => 'purchase_date', 'value' => '02/01/2028', 'table_id' => $table->id, 'expected_version' => 0],
            ['index' => 0, 'field' => 'item_name', 'value' => 'Beras', 'table_id' => $table->id, 'expected_version' => 0],
            ['index' => 0, 'field' => 'quantity_kg', 'value' => '10 kg', 'table_id' => $table->id, 'expected_version' => 0],
            ['index' => 0, 'field' => 'price', 'value' => 'Rp 12.500', 'table_id' => $table->id, 'expected_version' => 0],
            ['index' => 1, 'field' => 'item_name', 'value' => 'Lauk', 'table_id' => $table->id, 'expected_version' => 0],
            ['index' => 1, 'field' => 'price', 'value' => '7500', 'table_id' => $table->id, 'expected_version' => 0],
        ];
        for ($index = 2; $index < 116; $index++) {
            $changes[] = [
                'index' => $index,
                'field' => 'item_name',
                'value' => "Item {$index}",
                'table_id' => $table->id,
                'expected_version' => 0,
            ];
        }

        $component->call('saveCells', $changes)
            ->assertReturned(fn (array $result): bool => $result['status'] === 'success' && count($result['saved']) === 120)
            ->assertSet('tables.0.total', 20000.0)
            ->assertSet('tables.0.rows.0.item_name', 'Beras')
            ->assertSet('tables.0.rows.1.price', '7500.00');

        $this->assertDatabaseCount('meal_allowance_entries', 116);
        $this->assertDatabaseHas('meal_allowance_entries', [
            'meal_allowance_table_id' => $table->id,
            'row_number' => 1,
            'purchase_date' => '02/01/2028',
            'item_name' => 'Beras',
            'quantity_kg' => '10 kg',
            'price' => '12500.00',
        ]);
        $this->assertDatabaseHas('meal_allowance_entries', [
            'meal_allowance_table_id' => $table->id,
            'row_number' => 2,
            'item_name' => 'Lauk',
            'price' => '7500.00',
        ]);
        $this->assertSame(120, CompanyActivityLog::where('action', 'meal_allowance_cell_changed')->count());
        $this->assertSame(120, SpreadsheetActivity::where('group_id', $group->id)
            ->where('action', 'meal_allowance_cell_changed')->count());
        $itemActivity = SpreadsheetActivity::where('group_id', $group->id)
            ->where('new_value', 'Beras')
            ->firstOrFail();
        $this->assertSame($owner->id, $itemActivity->user_id);
        $this->assertSame('item_name', $itemActivity->details['field']);
        $this->assertSame('uang_makan', $itemActivity->details['module']);

        // A stale client cannot overwrite the committed value, even in a batch.
        $component->call('saveCells', [
            ['index' => 0, 'field' => 'price', 'value' => '99999', 'table_id' => $table->id, 'expected_version' => 0],
        ])->assertReturned(fn (array $result): bool => $result['status'] === 'conflict');
        $this->assertDatabaseHas('meal_allowance_entries', [
            'meal_allowance_table_id' => $table->id,
            'row_number' => 1,
            'price' => '12500.00',
        ]);
        $this->assertSame(120, CompanyActivityLog::where('action', 'meal_allowance_cell_changed')->count());

        // Editing multiple existing cells remains a single consistent commit.
        $component->call('saveCells', [
            ['index' => 0, 'field' => 'price', 'value' => '13000', 'table_id' => $table->id, 'expected_version' => 1],
            ['index' => 1, 'field' => 'item_name', 'value' => 'Lauk dan Sayur', 'table_id' => $table->id, 'expected_version' => 1],
        ])->assertReturned(fn (array $result): bool => $result['status'] === 'success' && count($result['saved']) === 2)
            ->assertSet('tables.0.total', 20500.0);

        Livewire::test(MealAllowanceWorkspace::class, ['monthlyWorkspaceId' => $workspace->id])
            ->assertSet('tables.0.total', 20500.0)
            ->assertSet('tables.0.rows.0.price', '13000.00')
            ->assertSet('tables.0.rows.1.item_name', 'Lauk dan Sayur');
        $this->assertDatabaseCount('meal_allowance_entries', 116);
    }

    public function test_formula_bar_saves_cells_and_recalculates_total(): void
    {
        $owner = User::create([
            'name' => 'Meal Owner',
            'email' => 'meal-owner@example.test',
            'password' => bcrypt('password'),
            'role' => 'owner',
        ]);
        $year = OperationalYear::create([
            'year' => 2027,
            'is_active' => true,
            'is_archived' => false,
            'created_by' => $owner->id,
        ]);
        $group = FisheriesGroup::create([
            'name' => 'Januari 2027',
            'category' => 'Bulanan',
            'invite_code' => 'MEAL-2027-01',
            'location' => 'Utama',
            'created_by' => $owner->id,
            'operational_year' => 2027,
            'operational_month' => 1,
        ]);
        $workspace = MonthlyWorkspace::create([
            'year_id' => $year->id,
            'month' => 1,
            'name' => 'Januari',
            'group_id' => $group->id,
            'status' => 'active',
        ]);

        $this->actingAs($owner);

        $component = Livewire::test(MealAllowanceWorkspace::class, ['monthlyWorkspaceId' => $workspace->id])
            ->assertSee('D')
            ->assertSee('TANGGAL')
            ->assertSee('NAMA BARANG')
            ->assertSee('JUMLAH/KG')
            ->assertSee('HARGA')
            ->assertSee('meal-row-number')
            ->assertSee('data-meal-coordinate="D2"', false)
            ->assertSee('meal-total-main')
            ->assertSet('tables.0.row_count', 10)
            ->assertSet('tables.0.rows.9.row_number', 10)
            ->assertSet('tables.0.total', 0.0)
            ->assertSee('position: sticky !important', false)
            ->assertSee('top: 24px', false)
            ->assertSee('meal-core-column')
            ->assertSee('background: #fff !important', false)
            ->assertSee('>NO</th>', false)
            ->assertSee('>11</th>', false)
            ->assertSee('M3 10h18M3 14h18', false)
            ->assertSee('M17 9V7a2 2 0 00-2-2H5', false)
            ->assertSee('Backup Spreadsheet')
            ->assertSee('TAMBAH BARIS')
            ->assertSee('x-model="activeValue"', false)
            ->call('saveCell', 0, 'item_name', '');

        $this->assertDatabaseCount('meal_allowance_entries', 0);

        $component
            ->call('saveCell', 0, 'price', 'Rp 12.500')
            ->assertHasNoErrors()
            ->assertSet('total', 12500.0)
            ->call('saveCell', 0, 'purchase_date', '23/12/2026')
            ->call('saveCell', 0, 'quantity_kg', '2,5 kg')
            ->assertSet('rows.0.quantity_kg', '2,5 kg')
            ->call('saveCell', 1, 'price', '7500')
            ->assertSet('total', 20000.0)
            ->call('saveCell', 1, 'price', '')
            ->assertSet('total', 12500.0)
            ->assertDontSee('wire:click="saveCell"');

        $this->assertSame(1, MealAllowanceEntry::where('monthly_workspace_id', $workspace->id)->count());
        $this->assertDatabaseHas('meal_allowance_entries', [
            'monthly_workspace_id' => $workspace->id,
            'row_number' => 1,
            'price' => '12500.00',
            'purchase_date' => '23/12/2026',
            'quantity_kg' => '2,5 kg',
        ]);

        $table = MealAllowanceTable::where('monthly_workspace_id', $workspace->id)->firstOrFail();
        $component
            ->call('addRow', $table->id)
            ->assertSet('tables.0.row_count', 11)
            ->assertSet('total', 12500.0)
            ->assertSet('tables.0.rows.10.purchase_date', '')
            ->call('saveCell', 10, 'price', '42000', $table->id)
            ->assertSet('total', 54500.0)
            ->call('addRow', $table->id)
            ->assertSet('tables.0.row_count', 12)
            ->assertSet('tables.0.rows.11.price', '')
            ->assertSee('data-meal-coordinate="D13"', false);
        $this->assertSame(1, substr_count($component->html(), 'TAMBAH BARIS'));
        $this->assertDatabaseCount('meal_allowance_tables', 1);
        $this->assertCount(12, $component->get('tables.0.rows'));

        Livewire::test(MealAllowanceWorkspace::class, ['monthlyWorkspaceId' => $workspace->id])
            ->assertSet('tables.0.total', 54500.0)
            ->assertSet('tables.0.rows.0.purchase_date', '23/12/2026')
            ->assertSet('tables.0.row_count', 12)
            ->assertSet('tables.0.rows.10.price', '42000.00')
            ->assertSet('tables.0.rows.11.price', '')
            ->assertSet('total', 54500.0);

        $this->get(route('meal-allowance.export', [2027, 1]))
            ->assertOk()
            ->assertDownload('Uang_Makan_Januari_2027.xlsx');

        $this->get(route('meal-allowance.workspace', [2027, 1]))
            ->assertOk()
            ->assertSee('min-w-0 overflow-hidden flex flex-col', false)
            ->assertSee('meal-sheet-scroll flex-1 min-h-0 min-w-0', false)
            ->assertDontSee('Status koneksi real-time')
            ->assertDontSee('Offline');

        $this->get(route('company.month', [2027, 1]))
            ->assertOk()
            ->assertSee('Uang Makan')
            ->assertSee(route('meal-allowance.workspace', [2027, 1]));

        $this->get(route('company.workspace', [2027, 1]))
            ->assertOk()
            ->assertSee(route('meal-allowance.workspace', [2027, 1]))
            ->assertDontSee('Status koneksi real-time')
            ->assertDontSee('Offline')
            ->assertSee('M3 3h2l.4 2M7 13h10', false);
        $this->get(route('payroll.workspace', [2027, 1, 'absensi']))
            ->assertOk()
            ->assertSee(route('meal-allowance.workspace', [2027, 1]))
            ->assertDontSee('Status koneksi real-time')
            ->assertDontSee('Offline')
            ->assertSee('M3 3h2l.4 2M7 13h10', false);

        $this->assertDatabaseHas('company_activity_logs', [
            'user_id' => $owner->id,
            'action' => 'meal_allowance_cell_changed',
        ]);
        $this->assertDatabaseHas('spreadsheet_activities', [
            'group_id' => $group->id,
            'user_id' => $owner->id,
            'action' => 'meal_allowance_row_added',
        ]);

        CompanyActivityLog::create([
            'user_id' => $owner->id,
            'user_name' => $owner->name,
            'action' => 'payroll_record_updated',
            'resource_type' => 'PayrollRecord',
            'description' => 'Payroll test activity',
            'properties' => ['module' => 'payroll'],
            'created_at' => now(),
        ]);
        CompanyActivityLog::create([
            'user_id' => $owner->id,
            'user_name' => $owner->name,
            'action' => 'analisa_cell_changed',
            'resource_type' => 'SpreadsheetActivity',
            'description' => 'Analisa test activity',
            'properties' => ['module' => 'analisa'],
            'created_at' => now(),
        ]);
        $filteredActivity = $this->getJson(route('company.activity-logs.index', [
            'module' => 'uang_makan',
            'user_id' => $owner->id,
            'date' => now('Asia/Jakarta')->toDateString(),
        ]));
        $filteredActivity->assertOk();
        $this->assertStringContainsString('meal_allowance_cell_changed', $filteredActivity->json('table_html'));
        $this->assertStringNotContainsString('Payroll test activity', $filteredActivity->json('table_html'));

        $activityPage = $this->get(route('company.activity-logs.index'));
        $activityPage->assertOk()
            ->assertSee('name="module"', false)
            ->assertSee('option value="all">Semua Tindakan', false)
            ->assertSee('option value="analisa">Analisa', false)
            ->assertSee('option value="payroll">Payroll', false)
            ->assertSee('option value="uang_makan">Uang Makan', false)
            ->assertSee('name="user_id"', false)
            ->assertSee('name="date"', false)
            ->assertDontSee('name="action"', false);
        $payrollFilteredActivity = $this->getJson(route('company.activity-logs.index', ['module' => 'payroll']));
        $payrollFilteredActivity->assertOk();
        $this->assertStringContainsString('Payroll test activity', $payrollFilteredActivity->json('table_html'));
        $analisaFilteredActivity = $this->getJson(route('company.activity-logs.index', ['module' => 'analisa']));
        $analisaFilteredActivity->assertOk();
        $this->assertStringContainsString('Analisa test activity', $analisaFilteredActivity->json('table_html'));

        $changeCount = CompanyActivityLog::where('action', 'meal_allowance_cell_changed')->count();
        $component->call('saveCell', 10, 'price', '42000', $table->id);
        $this->assertSame($changeCount, CompanyActivityLog::where('action', 'meal_allowance_cell_changed')->count());

        $component
            ->assertSee('Hapus baris ini beserta seluruh datanya secara permanen', false)
            ->call('deleteRow', 0, $table->id)
            ->assertSet('tables.0.row_count', 11)
            ->assertSet('tables.0.rows.9.price', '42000.00')
            ->assertSet('total', 42000.0);

        $this->assertDatabaseMissing('meal_allowance_entries', [
            'meal_allowance_table_id' => $table->id,
            'row_number' => 1,
        ]);
        $this->assertDatabaseHas('meal_allowance_entries', [
            'meal_allowance_table_id' => $table->id,
            'monthly_workspace_id' => $workspace->id,
            'row_number' => 10,
            'price' => '42000.00',
        ]);
        $this->assertDatabaseHas('company_activity_logs', [
            'user_id' => $owner->id,
            'action' => 'meal_allowance_row_deleted',
        ]);
        $this->assertDatabaseHas('spreadsheet_activities', [
            'group_id' => $group->id,
            'user_id' => $owner->id,
            'action' => 'meal_allowance_row_deleted',
        ]);
        $component
            ->call('saveCell', 9, 'price', '99999', $table->id, 0)
            ->assertReturned(false)
            ->assertDispatched('meal-allowance-conflict');
        $this->assertDatabaseHas('meal_allowance_entries', [
            'meal_allowance_table_id' => $table->id,
            'row_number' => 10,
            'price' => '42000.00',
        ]);

        $unrelatedTable = MealAllowanceTable::create([
            'monthly_workspace_id' => $workspace->id,
            'position' => 2,
            'row_count' => 1,
        ]);
        $unrelatedEntry = MealAllowanceEntry::create([
            'monthly_workspace_id' => $workspace->id,
            'meal_allowance_table_id' => $unrelatedTable->id,
            'row_number' => 1,
            'item_name' => 'Record terpisah',
        ]);
        $table->delete();
        $this->assertDatabaseMissing('meal_allowance_entries', ['meal_allowance_table_id' => $table->id]);
        $this->assertDatabaseHas('meal_allowance_entries', [
            'id' => $unrelatedEntry->id,
            'meal_allowance_table_id' => $unrelatedTable->id,
        ]);
    }

    public function test_noop_acknowledgment_validation_feedback_raw_value_and_single_batch_broadcast(): void
    {
        Event::fake([MealAllowanceUpdated::class]);

        $owner = User::create([
            'name' => 'Opt Owner',
            'email' => 'opt-meal-owner@example.test',
            'password' => bcrypt('password'),
            'role' => 'owner',
        ]);
        $year = OperationalYear::create([
            'year' => 2029,
            'is_active' => true,
            'is_archived' => false,
            'created_by' => $owner->id,
        ]);
        $group = FisheriesGroup::create([
            'name' => 'Februari 2029',
            'category' => 'Bulanan',
            'invite_code' => 'MEAL-2029-02',
            'location' => 'Utama',
            'created_by' => $owner->id,
            'operational_year' => 2029,
            'operational_month' => 2,
        ]);
        $workspace = MonthlyWorkspace::create([
            'year_id' => $year->id,
            'month' => 2,
            'name' => 'Februari',
            'group_id' => $group->id,
            'status' => 'active',
        ]);

        $this->actingAs($owner);
        $component = Livewire::test(MealAllowanceWorkspace::class, ['monthlyWorkspaceId' => $workspace->id]);
        $table = MealAllowanceTable::where('monthly_workspace_id', $workspace->id)->firstOrFail();

        // 1. Batch save dispatches exactly ONE MealAllowanceUpdated event carrying all changes
        $component->call('saveCells', [
            ['index' => 0, 'field' => 'purchase_date', 'value' => '02/02/2029', 'table_id' => $table->id, 'expected_version' => 0],
            ['index' => 0, 'field' => 'item_name', 'value' => 'Ikan Tongkol', 'table_id' => $table->id, 'expected_version' => 0],
            ['index' => 0, 'field' => 'price', 'value' => 'Rp 35.000', 'table_id' => $table->id, 'expected_version' => 0],
        ])->assertReturned(fn (array $res): bool => $res['status'] === 'success'
            && count($res['saved']) === 3
            && count($res['acknowledged_keys']) === 3);

        Event::assertDispatchedTimes(MealAllowanceUpdated::class, 1);
        Event::assertDispatched(MealAllowanceUpdated::class, function (MealAllowanceUpdated $event) use ($table) {
            return $event->tableId === $table->id
                && count($event->changes) === 3
                && (float) $event->tableTotal === 35000.0;
        });

        // 2. Saving identical value (no-op / duplicate submit) returns acknowledged_keys without duplicate DB/log writes
        $activityCountBefore = CompanyActivityLog::where('action', 'meal_allowance_cell_changed')->count();
        $component->call('saveCells', [
            ['index' => 0, 'field' => 'price', 'value' => '35000', 'table_id' => $table->id, 'expected_version' => 1],
        ])->assertReturned(fn (array $res): bool => $res['status'] === 'success'
            && $res['saved'] === []
            && $res['acknowledged_keys'] === ["{$table->id}:0:price"]);
        $this->assertSame($activityCountBefore, CompanyActivityLog::where('action', 'meal_allowance_cell_changed')->count());

        // 3. Invalid input returns exact error_key and error_message without mutating DB
        $component->call('saveCells', [
            ['index' => 0, 'field' => 'price', 'value' => 'bukan-angka', 'table_id' => $table->id, 'expected_version' => 1],
        ])->assertReturned(fn (array $res): bool => $res['status'] === 'invalid'
            && $res['error_key'] === "{$table->id}:0:price"
            && $res['error_message'] === 'Masukkan angka yang valid.');
        $this->assertDatabaseHas('meal_allowance_entries', [
            'meal_allowance_table_id' => $table->id,
            'row_number' => 1,
            'price' => '35000.00',
        ]);

        // 4. Reopening the workspace renders data-raw-value, saveUrl & external JS controller cleanly
        $this->get(route('meal-allowance.workspace', [2029, 2]))
            ->assertOk()
            ->assertSee('meal-allowance-worksheet.js', false)
            ->assertSee('mealAllowanceWorkspaceController($wire,', false)
            ->assertSee(route('meal-allowance.cells.save'), false)
            ->assertSee('data-raw-value="35000.00"', false)
            ->assertSee('data-raw-value="Ikan Tongkol"', false)
            ->assertSee('Coba Simpan Lagi');

        // 5. Direct HTTP JSON save endpoint persists fast & enforces conflict/validation
        $this->postJson(route('meal-allowance.cells.save'), [
            'monthly_workspace_id' => $workspace->id,
            'changes' => [
                ['index' => 1, 'field' => 'item_name', 'value' => 'Cumi Segar', 'table_id' => $table->id, 'expected_version' => 0],
                ['index' => 1, 'field' => 'price', 'value' => '55000', 'table_id' => $table->id, 'expected_version' => 0],
            ],
        ])->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath("totals.{$table->id}", 90000);

        $this->assertDatabaseHas('meal_allowance_entries', [
            'meal_allowance_table_id' => $table->id,
            'row_number' => 2,
            'item_name' => 'Cumi Segar',
            'price' => '55000.00',
        ]);

        // Stale version over HTTP JSON endpoint returns 409 without overwriting
        $this->postJson(route('meal-allowance.cells.save'), [
            'monthly_workspace_id' => $workspace->id,
            'changes' => [
                ['index' => 1, 'field' => 'price', 'value' => '999999', 'table_id' => $table->id, 'expected_version' => 0],
            ],
        ])->assertStatus(409)
            ->assertJsonPath('status', 'conflict');

        $this->assertDatabaseHas('meal_allowance_entries', [
            'meal_allowance_table_id' => $table->id,
            'row_number' => 2,
            'price' => '55000.00',
        ]);

        // Locked Admin cannot call /meal-allowance/cells even directly
        $year->update(['password' => bcrypt('Secret2029')]);
        $admin = User::create([
            'name' => 'Meal Admin',
            'email' => 'meal-admin-http@example.test',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);
        \App\Models\GroupMember::create([
            'group_id' => $group->id,
            'user_id' => $admin->id,
            'role' => 'admin',
            'status' => 'Aktif',
        ]);

        $this->actingAs($admin)
            ->postJson(route('meal-allowance.cells.save'), [
                'monthly_workspace_id' => $workspace->id,
                'changes' => [
                    ['index' => 1, 'field' => 'item_name', 'value' => 'Blocked', 'table_id' => $table->id, 'expected_version' => 1],
                ],
            ])->assertForbidden();
    }

    public function test_clearing_cells_various_price_formats_and_delete_row_preserve_other_rows(): void
    {
        $owner = User::create([
            'name' => 'Delete & Price Owner',
            'email' => 'del-price-owner@example.test',
            'password' => bcrypt('password'),
            'role' => 'owner',
        ]);
        $year = OperationalYear::create([
            'year' => 2030,
            'is_active' => true,
            'is_archived' => false,
            'created_by' => $owner->id,
        ]);
        $group = FisheriesGroup::create([
            'name' => 'Maret 2030',
            'category' => 'Bulanan',
            'invite_code' => 'MEAL-2030-03',
            'location' => 'Utama',
            'created_by' => $owner->id,
            'operational_year' => 2030,
            'operational_month' => 3,
        ]);
        $workspace = MonthlyWorkspace::create([
            'year_id' => $year->id,
            'month' => 3,
            'name' => 'Maret',
            'group_id' => $group->id,
            'status' => 'active',
        ]);

        $this->actingAs($owner);
        $component = Livewire::test(MealAllowanceWorkspace::class, ['monthlyWorkspaceId' => $workspace->id]);
        $table = MealAllowanceTable::where('monthly_workspace_id', $workspace->id)->firstOrFail();

        // 1. Various Indonesian price formats save cleanly via HTTP JSON endpoint
        $this->postJson(route('meal-allowance.cells.save'), [
            'monthly_workspace_id' => $workspace->id,
            'changes' => [
                ['index' => 0, 'field' => 'item_name', 'value' => 'Ayam', 'table_id' => $table->id, 'expected_version' => 0],
                ['index' => 0, 'field' => 'price', 'value' => 'Rp. 50', 'table_id' => $table->id, 'expected_version' => 0],
                ['index' => 1, 'field' => 'price', 'value' => 'Rp 25.000,-', 'table_id' => $table->id, 'expected_version' => 0],
                ['index' => 2, 'field' => 'price', 'value' => "Rp\u{00A0}12.500", 'table_id' => $table->id, 'expected_version' => 0],
                ['index' => 3, 'field' => 'price', 'value' => '15,000', 'table_id' => $table->id, 'expected_version' => 0],
            ],
        ])->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath("totals.{$table->id}", 52550);

        $this->assertDatabaseHas('meal_allowance_entries', [
            'meal_allowance_table_id' => $table->id,
            'row_number' => 1,
            'price' => '50.00',
        ]);
        $this->assertDatabaseHas('meal_allowance_entries', [
            'meal_allowance_table_id' => $table->id,
            'row_number' => 2,
            'price' => '25000.00',
        ]);

        // 2. Clearing/deleting cell data via empty string "" (converted to null by ConvertEmptyStringsToNull) succeeds!
        $this->postJson(route('meal-allowance.cells.save'), [
            'monthly_workspace_id' => $workspace->id,
            'changes' => [
                ['index' => 0, 'field' => 'price', 'value' => '', 'table_id' => $table->id, 'expected_version' => 1],
                ['index' => 1, 'field' => 'price', 'value' => '', 'table_id' => $table->id, 'expected_version' => 1],
            ],
        ])->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath("totals.{$table->id}", 27500);

        $this->assertDatabaseHas('meal_allowance_entries', [
            'meal_allowance_table_id' => $table->id,
            'row_number' => 1,
            'item_name' => 'Ayam',
            'price' => null,
        ]);
        $this->assertDatabaseMissing('meal_allowance_entries', [
            'meal_allowance_table_id' => $table->id,
            'row_number' => 2,
        ]);

        // 3. Deleting a row via Livewire after HTTP saves preserves all other rows saved via HTTP!
        $component->call('deleteRow', 1, $table->id)
            ->assertSet('tables.0.row_count', 9)
            ->assertSet('tables.0.rows.0.item_name', 'Ayam')
            ->assertSet('tables.0.rows.1.price', '12500.00')
            ->assertSet('tables.0.rows.2.price', '15000.00')
            ->assertSet('tables.0.total', 27500.0);
    }
}
