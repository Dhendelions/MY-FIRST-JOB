<?php

namespace Tests\Feature;

use App\Livewire\MealAllowanceWorkspace;
use App\Models\FisheriesGroup;
use App\Models\MealAllowanceEntry;
use App\Models\MealAllowanceTable;
use App\Models\MonthlyWorkspace;
use App\Models\OperationalYear;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MealAllowanceWorkspaceTest extends TestCase
{
    use RefreshDatabase;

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
            ->assertSee('meal-sheet-scroll flex-1 min-h-0 min-w-0', false);

        $this->get(route('company.month', [2027, 1]))
            ->assertOk()
            ->assertSee('Uang Makan')
            ->assertSee(route('meal-allowance.workspace', [2027, 1]));

        $this->get(route('company.workspace', [2027, 1]))
            ->assertOk()
            ->assertSee(route('meal-allowance.workspace', [2027, 1]))
            ->assertSee('M3 3h2l.4 2M7 13h10', false);
        $this->get(route('payroll.workspace', [2027, 1, 'absensi']))
            ->assertOk()
            ->assertSee(route('meal-allowance.workspace', [2027, 1]))
            ->assertSee('M3 3h2l.4 2M7 13h10', false);
    }
}
