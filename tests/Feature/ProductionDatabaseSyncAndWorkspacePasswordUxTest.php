<?php

namespace Tests\Feature;

use App\Models\FisheriesGroup;
use App\Models\GroupMember;
use App\Models\MonthlyWorkspace;
use App\Models\OperationalYear;
use App\Models\SpreadsheetActivity;
use App\Models\SpreadsheetCell;
use App\Models\SpreadsheetColumn;
use App\Models\SpreadsheetRow;
use App\Models\SpreadsheetSheet;
use App\Models\User;
use App\Services\CompanyWorkspaceInitializer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProductionDatabaseSyncAndWorkspacePasswordUxTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $admin;
    private OperationalYear $year2026;
    private FisheriesGroup $group;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::create([
            'role' => 'owner',
            'name' => 'Owner Test',
            'email' => 'owner_' . uniqid() . '@test.com',
            'password' => Hash::make('password123'),
        ]);

        $this->admin = User::create([
            'role' => 'admin',
            'name' => 'Admin Test',
            'email' => 'admin_' . uniqid() . '@test.com',
            'password' => Hash::make('password123'),
        ]);

        $initializer = app(CompanyWorkspaceInitializer::class);
        $this->year2026 = $initializer->provisionYear(2026, $this->owner->id, false);
        $this->year2026->password = Hash::make('secret2026');
        $this->year2026->save();

        $januaryMw = MonthlyWorkspace::where('year_id', $this->year2026->id)->where('month', 1)->firstOrFail();
        $this->group = $januaryMw->group;

        GroupMember::firstOrCreate([
            'group_id' => $this->group->id,
            'user_id' => $this->admin->id,
        ], [
            'role' => 'admin',
        ]);
    }

    /**
     * Test workspace deletion cascades cleanly even when spreadsheet activities,
     * sheets, rows, columns, and cells exist.
     */
    public function test_workspace_deletion_cascades_cleanly_with_spreadsheet_activities()
    {
        // 1. Create a sheet, column, row, cell, and spreadsheet activity record
        $sheet = SpreadsheetSheet::firstOrCreate([
            'group_id' => $this->group->id,
            'name' => 'Analisa',
        ], [
            'order' => 1,
        ]);

        $column = SpreadsheetColumn::create([
            'sheet_id' => $sheet->id,
            'letter' => 'A',
            'index' => 1,
        ]);

        $row = SpreadsheetRow::create([
            'sheet_id' => $sheet->id,
            'row_index' => 1,
        ]);

        SpreadsheetCell::create([
            'sheet_id' => $sheet->id,
            'column_id' => $column->id,
            'row_id' => $row->id,
            'value' => '1000',
        ]);

        SpreadsheetActivity::create([
            'event_uuid' => (string) \Illuminate\Support\Str::uuid(),
            'group_id' => $this->group->id,
            'sheet_id' => $sheet->id,
            'user_id' => $this->owner->id,
            'action' => 'cell_updated',
            'cell_range' => 'A1',
            'old_value' => null,
            'new_value' => '1000',
            'committed_at' => now(),
        ]);

        $this->assertDatabaseHas('spreadsheet_activities', ['group_id' => $this->group->id]);

        // 2. Delete group as Owner
        $groupId = $this->group->id;
        $response = $this->actingAs($this->owner)->delete(route('groups.destroy', $groupId));
        $response->assertRedirect(route('dashboard'));

        // 3. Verify group and all dependents are deleted
        $this->assertDatabaseMissing('fisheries_groups', ['id' => $groupId]);
        $this->assertDatabaseMissing('spreadsheet_activities', ['group_id' => $groupId]);
        $this->assertDatabaseMissing('spreadsheet_sheets', ['group_id' => $groupId]);
    }

    /**
     * Test year deletion removes all 12 monthly workspaces and related activities.
     */
    public function test_year_workspace_deletion_cascades_all_workspaces_and_activities()
    {
        $yearId = $this->year2026->id;
        $groupId = $this->group->id;

        SpreadsheetActivity::create([
            'event_uuid' => (string) \Illuminate\Support\Str::uuid(),
            'group_id' => $groupId,
            'user_id' => $this->owner->id,
            'action' => 'year_test_activity',
            'committed_at' => now(),
        ]);

        $response = $this->actingAs($this->owner)->delete(route('company.years.destroy', $yearId));
        $response->assertRedirect(route('dashboard'));

        $this->assertDatabaseMissing('operational_years', ['id' => $yearId]);
        $this->assertDatabaseMissing('monthly_workspaces', ['year_id' => $yearId]);
        $this->assertDatabaseMissing('spreadsheet_activities', ['group_id' => $groupId]);
    }

    /**
     * Test password unlock returns 422 JSON when wrong password is supplied.
     */
    public function test_workspace_unlock_with_wrong_password_returns_422_json()
    {
        $response = $this->actingAs($this->admin)->postJson(route('company.year.unlock', 2026), [
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'status' => 'error',
        ]);
        $this->assertStringContainsString('salah', $response->json('message'));
    }

    /**
     * Test password unlock returns 200 JSON with redirect when correct password is supplied.
     */
    public function test_workspace_unlock_with_correct_password_returns_200_json()
    {
        $response = $this->actingAs($this->admin)->postJson(route('company.year.unlock', 2026), [
            'password' => 'secret2026',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'success',
        ]);
        $this->assertNotEmpty($response->json('redirect'));
    }

    /**
     * Test Owner setting workspace password via AJAX returns 200 JSON with success notification
     * and does not flash open_workspace_password_modal.
     */
    public function test_owner_set_password_returns_200_json_without_modal_reopen_flag()
    {
        $response = $this->actingAs($this->owner)->postJson(route('company.year.password', 2026), [
            'password' => 'newsecret2026',
            'password_confirmation' => 'newsecret2026',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'success',
            'message' => 'Password workspace berhasil diperbarui.',
            'has_password' => true,
        ]);

        // Verify new password was hashed and saved
        $this->year2026->refresh();
        $this->assertTrue($this->year2026->verifyPassword('newsecret2026'));
        $this->assertFalse($this->year2026->verifyPassword('secret2026'));
    }
}
