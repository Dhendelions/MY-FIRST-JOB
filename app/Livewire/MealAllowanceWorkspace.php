<?php

namespace App\Livewire;

use App\Events\MealAllowanceUpdated;
use App\Models\MealAllowanceEntry;
use App\Models\MealAllowanceTable;
use App\Models\MonthlyWorkspace;
use App\Services\MealAllowancePersistenceService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;

class MealAllowanceWorkspace extends Component
{
    #[Locked]
    public int $monthlyWorkspaceId = 0;
    #[Locked]
    public int $workspaceYear = 0;
    #[Locked]
    public int $workspaceMonth = 0;

    public array $tables = [];
    public array $rows = [];
    public bool $isLocked = false;
    public float $total = 0;
    public array $cellVersions = [];

    private ?MonthlyWorkspace $workspaceRecord = null;

    public function boot(): void
    {
        if ($this->monthlyWorkspaceId > 0) {
            $this->workspaceRecord = $this->authorizeWorkspace();
        }
    }

    public function mount(int $monthlyWorkspaceId): void
    {
        $this->monthlyWorkspaceId = $monthlyWorkspaceId;
        $this->workspaceRecord = $this->authorizeWorkspace();
        $this->workspaceYear = (int) $this->workspaceRecord->year->year;
        $this->workspaceMonth = (int) $this->workspaceRecord->month;
        $this->loadRows();
    }

    public function loadRows(): void
    {
        $workspace = $this->workspaceRecord ?? $this->authorizeWorkspace();
        $this->isLocked = (bool) $workspace->year?->is_archived;

        $this->ensureInitialTable($workspace);
        $tables = $workspace->mealAllowanceTables()
            ->select(['id', 'monthly_workspace_id', 'position', 'row_count'])
            ->with(['entries' => static function ($query): void {
                $query->select([
                    'id',
                    'meal_allowance_table_id',
                    'row_number',
                    'purchase_date',
                    'item_name',
                    'quantity_kg',
                    'price',
                ])->orderBy('row_number');
            }])
            ->get();

        $this->tables = [];
        $this->cellVersions = [];
        $tableVersionCacheKeys = [];
        foreach ($tables as $table) {
            $tableVersionCacheKeys[(int) $table->id] = $this->tableVersionCacheKey($workspace->id, (int) $table->id);
        }
        $tableVersionMaps = $tableVersionCacheKeys !== []
            ? Cache::many(array_values($tableVersionCacheKeys))
            : [];

        foreach ($tables as $table) {
            $entries = $table->entries->keyBy('row_number');
            $rows = [];
            for ($rowNumber = 1; $rowNumber <= $table->row_count; $rowNumber++) {
                $entry = $entries->get($rowNumber);
                $rows[$rowNumber - 1] = [
                    'row_number' => $rowNumber,
                    'purchase_date' => (string) ($entry?->purchase_date ?? ''),
                    'item_name' => (string) ($entry?->item_name ?? ''),
                    'quantity_kg' => (string) ($entry?->quantity_kg ?? ''),
                    'price' => $entry?->price !== null ? (string) $entry->price : '',
                ];
            }

            $this->tables[] = [
                'id' => $table->id,
                'position' => $table->position,
                'row_count' => $table->row_count,
                'rows' => $rows,
                'total' => (float) $entries->sum(fn (MealAllowanceEntry $entry) => (float) ($entry->price ?? 0)),
            ];

            $verMap = $tableVersionMaps[$tableVersionCacheKeys[(int) $table->id]] ?? [];
            if (is_array($verMap)) {
                foreach ($verMap as $cellKey => $version) {
                    $verInt = (int) $version;
                    if ($verInt > 0) {
                        $this->cellVersions["{$table->id}:{$cellKey}"] = $verInt;
                    }
                }
            }
        }

        $this->rows = $this->tables[0]['rows'];
        $this->total = $this->tables[0]['total'];
    }

    public function addRow(?int $tableId = null): void
    {
        $workspace = $this->workspaceRecord ?? $this->authorizeWorkspace();
        if ($workspace->year?->isArchived()) {
            $this->isLocked = true;
            $this->dispatch('toast', message: 'Periode telah diarsipkan dan bersifat hanya baca.', type: 'error');
            return;
        }

        $lastTableIndex = array_key_last($this->tables);
        abort_if($lastTableIndex === null, 404);
        $tableId ??= (int) $this->tables[$lastTableIndex]['id'];
        $actor = Auth::user();
        abort_unless($actor, 403);
        $newRowNumber = DB::transaction(function () use ($workspace, $tableId, $actor): int {
            $table = MealAllowanceTable::where('monthly_workspace_id', $workspace->id)
                ->whereKey($tableId)
                ->lockForUpdate()
                ->firstOrFail();
            $oldRowCount = (int) $table->row_count;
            $table->row_count = $oldRowCount + 1;
            $table->save();

            $this->recordActivity(
                $workspace,
                $actor,
                'meal_allowance_row_added',
                "Baris {$table->row_count} ditambahkan pada workspace Uang Makan.",
                ['row_count' => $oldRowCount],
                ['row_count' => (int) $table->row_count],
                ['table_id' => $table->id, 'row_number' => (int) $table->row_count, 'user_role' => $this->resolveActorRole($workspace, $actor)]
            );

            return (int) $table->row_count;
        });

        $tableIndex = collect($this->tables)->search(fn (array $item) => (int) $item['id'] === $tableId);
        abort_if($tableIndex === false, 404);

        // Do not reload every table after adding one empty row.  Apart from making
        // the button feel slow, that used to replace a user's local spreadsheet
        // state while they were working in another table.
        $this->tables[$tableIndex]['row_count'] = $newRowNumber;
        $this->tables[$tableIndex]['rows'][] = [
            'row_number' => $newRowNumber,
            'purchase_date' => '',
            'item_name' => '',
            'quantity_kg' => '',
            'price' => '',
        ];
        foreach (['purchase_date', 'item_name', 'quantity_kg', 'price'] as $field) {
            unset($this->cellVersions["{$tableId}:" . ($newRowNumber - 1) . ":{$field}"]);
        }
        if ($tableIndex === 0) {
            $this->rows = $this->tables[0]['rows'];
            $this->total = $this->tables[0]['total'];
        }

        \App\Support\RealtimeBroadcaster::afterResponse(new MealAllowanceUpdated(
            workspaceId: $workspace->id,
            tableId: $tableId,
            action: 'row_added',
            index: $newRowNumber - 1,
            field: null,
            coord: null,
            value: '',
            displayValue: '',
            tableTotal: (float) $this->tables[$tableIndex]['total'],
            version: 1,
            editor: MealAllowanceUpdated::editorFromUser(Auth::user()),
            savedAt: now()->format('H:i:s'),
        ));
        $this->dispatch('refreshActivityHistory');
        $this->dispatch('toast', message: 'Baris Uang Makan baru ditambahkan.', type: 'success');
    }

    public function saveCell(int $index, string $field, string $value, ?int $tableId = null, ?int $expectedVersion = null): bool
    {
        abort_unless($index >= 0, 404);
        abort_unless(in_array($field, ['purchase_date', 'item_name', 'quantity_kg', 'price'], true), 404);

        $workspace = $this->workspaceRecord ?? $this->authorizeWorkspace();
        if ($workspace->year?->isArchived()) {
            $this->isLocked = true;
            $this->dispatch('toast', message: 'Periode telah diarsipkan dan bersifat hanya baca.', type: 'error');
            return false;
        }

        $targetTableId = $tableId ?? (int) ($this->tables[0]['id'] ?? 0);
        if ($targetTableId <= 0) {
            $targetTableId = (int) $workspace->mealAllowanceTables()->value('id');
            abort_if($targetTableId <= 0, 404);
        }
        $tableIndex = collect($this->tables)->search(fn (array $item) => (int) $item['id'] === $targetTableId);
        abort_if($tableIndex === false, 404);

        $value = trim($value);
        $validationValue = $value === '' ? null : $value;
        if ($field === 'price' && $value !== '') {
            $validationValue = $this->normalizePrice($value);
        }

        $rules = match ($field) {
            'purchase_date' => ['nullable', 'string', 'max:50'],
            'item_name' => ['nullable', 'string', 'max:255'],
            'quantity_kg' => ['nullable', 'string', 'max:50'],
            'price' => ['nullable', 'numeric', 'min:0'],
            default => [],
        };
        $validator = Validator::make(['value' => $validationValue], ['value' => $rules], [
            'value.numeric' => 'Masukkan angka yang valid.',
            'value.min' => 'Nilai tidak boleh negatif.',
            'value.max' => 'Nama barang maksimal 255 karakter.',
        ]);
        if ($validator->fails()) {
            $this->addError('value', $validator->errors()->first('value'));
            return false;
        }

        $actor = Auth::user();
        abort_unless($actor, 403);
        $actorRole = $this->resolveActorRole($workspace, $actor);
        $newValue = $field === 'price'
            ? ($validationValue === null ? null : number_format((float) $validationValue, 2, '.', ''))
            : ($value === '' ? null : $value);
        $result = DB::transaction(function () use ($workspace, $targetTableId, $tableIndex, $index, $field, $expectedVersion, $newValue, $actor, $actorRole): array {
            $lockedTable = MealAllowanceTable::where('monthly_workspace_id', $workspace->id)
                ->whereKey($targetTableId)
                ->lockForUpdate()
                ->firstOrFail();
            abort_unless($index < $lockedTable->row_count, 404);

            $tableCacheKey = $this->tableVersionCacheKey($workspace->id, $lockedTable->id);
            $tableVersions = Cache::get($tableCacheKey, []);
            if (!is_array($tableVersions)) {
                $tableVersions = [];
            }
            $cellSubKey = "{$index}:{$field}";
            $currentVersion = (int) ($tableVersions[$cellSubKey] ?? 0);
            if ($expectedVersion !== null && $expectedVersion !== $currentVersion) {
                return ['conflict' => true, 'current_version' => $currentVersion, 'table_id' => $lockedTable->id];
            }

            $entry = MealAllowanceEntry::where('meal_allowance_table_id', $lockedTable->id)
                ->where('row_number', $index + 1)
                ->lockForUpdate()
                ->first();

            $oldValue = $entry?->{$field};
            $oldValue = $oldValue === null ? null : (string) $oldValue;
            $normalizedNewValue = $newValue === null ? null : (string) $newValue;
            $changed = $oldValue !== $normalizedNewValue;

            if ($changed) {
                $entry ??= new MealAllowanceEntry([
                    'monthly_workspace_id' => $workspace->id,
                    'meal_allowance_table_id' => $lockedTable->id,
                    'row_number' => $index + 1,
                ]);
                $entry->{$field} = $newValue;
                $isEmpty = $entry->purchase_date === null
                    && trim((string) $entry->item_name) === ''
                    && $entry->quantity_kg === null
                    && $entry->price === null;

                if ($isEmpty) {
                    if ($entry->exists) {
                        $entry->delete();
                    }
                } else {
                    $entry->save();
                }

                $this->recordActivity(
                    $workspace,
                    $actor,
                    'meal_allowance_cell_changed',
                    "Data Uang Makan baris " . ($index + 1) . " ({$field}) diperbarui.",
                    $oldValue,
                    $normalizedNewValue,
                    [
                        'table_id' => $lockedTable->id,
                        'row_number' => $index + 1,
                        'field' => $field,
                        'user_role' => $actorRole,
                    ]
                );
            }

            $savedValue = $changed ? $normalizedNewValue : $oldValue;
            $nextVersion = $changed ? $currentVersion + 1 : $currentVersion;
            if ($changed) {
                $tableVersions[$cellSubKey] = $nextVersion;
                Cache::put($tableCacheKey, $tableVersions, now()->addDays(7));
            }

            return [
                'conflict' => false,
                'table_id' => $lockedTable->id,
                'changed' => $changed,
                'saved_value' => $savedValue ?? '',
                'total' => $changed
                    ? (float) DB::table('meal_allowance_entries')->where('meal_allowance_table_id', $lockedTable->id)->sum('price')
                    : (float) ($this->tables[$tableIndex]['total'] ?? 0),
                'version' => $nextVersion,
            ];
        });

        $tableId = (int) $result['table_id'];
        if ($result['conflict']) {
            $this->loadRows();
            $this->dispatch('meal-allowance-conflict', tableId: $tableId, index: $index, field: $field, currentVersion: $result['current_version']);
            $this->dispatch('toast', message: 'Konflik edit: sel ini baru saja diperbarui pengguna lain. Data terbaru telah dimuat.', type: 'warning');
            return false;
        }

        $savedVal = (string) $result['saved_value'];
        $this->tables[$tableIndex]['rows'][$index][$field] = $savedVal;
        if ($result['changed']) {
            $this->tables[$tableIndex]['total'] = $result['total'];
        }
        if ($tableIndex === 0) {
            $this->rows = $this->tables[$tableIndex]['rows'];
            $this->total = (float) $this->tables[$tableIndex]['total'];
        }

        $nextVersion = (int) $result['version'];
        $verKey = "{$tableId}:{$index}:{$field}";
        if ($nextVersion > 0) {
            $this->cellVersions[$verKey] = $nextVersion;
        }

        $displayVal = $field === 'price' && $savedVal !== ''
            ? 'Rp ' . number_format((float) $savedVal, 0, ',', '.')
            : $savedVal;
        $colLetters = ['purchase_date' => 'A', 'item_name' => 'B', 'quantity_kg' => 'C', 'price' => 'D'];
        $coord = ($colLetters[$field] ?? 'A') . ($index + 2);

        if ($result['changed']) {
            \App\Support\RealtimeBroadcaster::afterResponse(new MealAllowanceUpdated(
                workspaceId: $workspace->id,
                tableId: $tableId,
                action: 'cell_saved',
                index: $index,
                field: $field,
                coord: $coord,
                value: $savedVal,
                displayValue: $displayVal,
                tableTotal: (float) $this->tables[$tableIndex]['total'],
                version: $nextVersion,
                editor: MealAllowanceUpdated::editorFromUser($actor),
                savedAt: now()->format('H:i:s'),
            ));
            $this->dispatch('refreshActivityHistory');
        }

        $this->resetValidation();
        $this->dispatch('toast', message: 'Data Uang Makan tersimpan.', type: 'success');
        return true;
    }

    /**
     * Save a group of edited cells in one database transaction.
     *
     * The formula bar queues quick edits on the client and calls this method
     * once.  Keeping the legacy saveCell method above is intentional: it is
     * also used by existing integrations and gives the same validation and
     * concurrency guarantees for a single cell.
     *
     * @param array<int, array{index: int, field: string, value: string, table_id: int, expected_version?: int|null}> $changes
     * @return array{status: string, saved?: array<int, array<string, mixed>>, conflicts?: array<int, array<string, mixed>>}
     */
    public function saveCells(array $changes): array
    {
        if ($changes === []) {
            return ['status' => 'success', 'saved' => []];
        }

        $workspace = $this->workspaceRecord ?? $this->authorizeWorkspace();
        $actor = Auth::user();
        abort_unless($actor, 403);

        $result = app(MealAllowancePersistenceService::class)->saveCells($workspace, $actor, $changes);

        if ($result['status'] === 'locked') {
            $this->isLocked = true;
            $this->dispatch('toast', message: 'Periode telah diarsipkan dan bersifat hanya baca.', type: 'error');
            $this->skipRender();
            return ['status' => 'locked'];
        }

        if ($result['status'] === 'invalid') {
            $this->addError('value', $result['error_message'] ?? 'Nilai tidak valid.');
            $this->skipRender();
            return $result;
        }

        if ($result['status'] === 'conflict') {
            $firstConflict = $result['conflicts'][0];
            $this->dispatch(
                'meal-allowance-conflict',
                tableId: $firstConflict['table_id'],
                index: $firstConflict['index'],
                field: $firstConflict['field'],
                currentVersion: $firstConflict['current_version']
            );
            $this->skipRender();

            return $result;
        }

        $saved = $result['saved'] ?? [];
        if ($saved === []) {
            $this->resetValidation();
            $this->skipRender();

            return $result;
        }

        $tableIndexById = [];
        foreach ($this->tables as $idx => $item) {
            $tableIndexById[(int) $item['id']] = $idx;
        }
        foreach ($saved as $change) {
            $tid = (int) $change['table_id'];
            $tableIndex = $tableIndexById[$tid] ?? null;
            if ($tableIndex !== null) {
                $this->tables[$tableIndex]['rows'][$change['index']][$change['field']] = (string) ($change['saved_value'] ?? '');
                $this->tables[$tableIndex]['total'] = (float) ($result['totals'][$tid] ?? 0);
            }
            $this->cellVersions[$change['key']] = (int) $change['version'];
        }
        if (isset($this->tables[0])) {
            $this->rows = $this->tables[0]['rows'];
            $this->total = (float) $this->tables[0]['total'];
        }

        $this->resetValidation();
        $this->dispatch('refreshActivityHistory');
        $this->dispatch('toast', message: 'Data Uang Makan tersimpan.', type: 'success');
        $this->skipRender();

        return $result;
    }

    public function deleteRow(int $index, int $tableId): void
    {
        abort_unless($index >= 0, 404);

        $workspace = $this->workspaceRecord ?? $this->authorizeWorkspace();
        if ($workspace->year?->isArchived()) {
            $this->isLocked = true;
            $this->dispatch('toast', message: 'Periode telah diarsipkan dan bersifat hanya baca.', type: 'error');
            return;
        }

        $actor = Auth::user();
        abort_unless($actor, 403);
        $result = DB::transaction(function () use ($workspace, $actor, $index, $tableId): array {
            $table = MealAllowanceTable::where('monthly_workspace_id', $workspace->id)
                ->whereKey($tableId)
                ->lockForUpdate()
                ->firstOrFail();
            abort_unless($index < $table->row_count, 404);

            $rowNumber = $index + 1;
            $deletedEntry = MealAllowanceEntry::where('monthly_workspace_id', $workspace->id)
                ->where('meal_allowance_table_id', $table->id)
                ->where('row_number', $rowNumber)
                ->lockForUpdate()
                ->first();
            $deletedValues = $deletedEntry?->only(['purchase_date', 'item_name', 'quantity_kg', 'price']) ?? [];
            $deletedEntry?->delete();

            $oldRowCount = (int) $table->row_count;
            $followingQuery = MealAllowanceEntry::where('monthly_workspace_id', $workspace->id)
                ->where('meal_allowance_table_id', $table->id)
                ->where('row_number', '>', $rowNumber)
                ->where('row_number', '<=', $oldRowCount);
            $shiftedRows = (clone $followingQuery)->count();
            $offset = $oldRowCount + 1;
            $followingQuery->update([
                'row_number' => DB::raw('row_number + ' . $offset),
                'updated_at' => now(),
            ]);
            MealAllowanceEntry::where('monthly_workspace_id', $workspace->id)
                ->where('meal_allowance_table_id', $table->id)
                ->where('row_number', '>', $rowNumber + $offset)
                ->where('row_number', '<=', $oldRowCount + $offset)
                ->update([
                    'row_number' => DB::raw('row_number - ' . ($offset + 1)),
                    'updated_at' => now(),
                ]);

            $table->row_count = $oldRowCount - 1;
            $table->save();

            $tableCacheKey = $this->tableVersionCacheKey($workspace->id, $table->id);
            $tableVersions = Cache::get($tableCacheKey, []);
            if (!is_array($tableVersions)) {
                $tableVersions = [];
            }
            $updatedTableVersions = [];
            for ($rowIndex = $index; $rowIndex < $oldRowCount; $rowIndex++) {
                foreach (['purchase_date', 'item_name', 'quantity_kg', 'price'] as $field) {
                    $subKey = "{$rowIndex}:{$field}";
                    $newVer = (int) ($tableVersions[$subKey] ?? 0) + 1;
                    $tableVersions[$subKey] = $newVer;
                    $updatedTableVersions["{$table->id}:{$subKey}"] = $newVer;
                }
            }
            Cache::put($tableCacheKey, $tableVersions, now()->addDays(7));

            $total = (float) DB::table('meal_allowance_entries')->where('meal_allowance_table_id', $table->id)->sum('price');
            $this->recordActivity(
                $workspace,
                $actor,
                'meal_allowance_row_deleted',
                "Baris {$rowNumber} dihapus dari workspace Uang Makan.",
                $deletedValues,
                ['row_count' => (int) $table->row_count],
                [
                    'table_id' => $table->id,
                    'row_number' => $rowNumber,
                    'shifted_rows' => $shiftedRows,
                    'user_role' => $this->resolveActorRole($workspace, $actor),
                ]
            );

            return [
                'table_id' => $table->id,
                'total' => $total,
                'row_count' => (int) $table->row_count,
                'versions' => $updatedTableVersions,
            ];
        });

        $tableIndex = collect($this->tables)->search(fn (array $item) => (int) $item['id'] === (int) $result['table_id']);
        abort_if($tableIndex === false, 404);
        array_splice($this->tables[$tableIndex]['rows'], $index, 1);
        foreach ($this->tables[$tableIndex]['rows'] as $rowIndex => &$row) {
            $row['row_number'] = $rowIndex + 1;
        }
        unset($row);
        $this->tables[$tableIndex]['row_count'] = $result['row_count'];
        $this->tables[$tableIndex]['total'] = $result['total'];
        foreach ($result['versions'] as $fullKey => $version) {
            $this->cellVersions[$fullKey] = (int) $version;
        }
        if ($tableIndex === 0) {
            $this->rows = $this->tables[0]['rows'];
            $this->total = $this->tables[0]['total'];
        }
        \App\Support\RealtimeBroadcaster::afterResponse(new MealAllowanceUpdated(
            workspaceId: $workspace->id,
            tableId: $result['table_id'],
            action: 'row_deleted',
            index: $index,
            field: null,
            coord: null,
            value: '',
            displayValue: '',
            tableTotal: $result['total'],
            version: 0,
            editor: MealAllowanceUpdated::editorFromUser($actor),
            savedAt: now()->format('H:i:s'),
        ));
        $this->dispatch('refreshActivityHistory');
        $this->dispatch('toast', message: 'Baris Uang Makan berhasil dihapus.', type: 'success');
    }

    /**
     * Persist per-cell audit details with two bulk inserts instead of issuing
     * two database requests for every changed cell.
     *
     * @param array<int, array<string, mixed>> $changes
     */
    private function recordCellActivities(
        MonthlyWorkspace $workspace,
        \App\Models\User $actor,
        string $actorRole,
        array $changes
    ): void {
        $now = now();
        $companyLogTime = now('Asia/Jakarta');
        $spreadsheetActivities = [];
        $companyActivities = [];

        foreach ($changes as $change) {
            $action = 'meal_allowance_cell_changed';
            $description = 'Data Uang Makan baris ' . ($change['index'] + 1) . " ({$change['field']}) diperbarui.";
            $details = [
                'table_id' => $change['table_id'],
                'row_number' => $change['index'] + 1,
                'field' => $change['field'],
                'user_role' => $actorRole,
                'module' => 'uang_makan',
                'workspace' => 'Uang Makan',
                'year' => $this->workspaceYear,
                'month' => $this->workspaceMonth,
            ];

            $spreadsheetActivities[] = [
                'event_uuid' => (string) Str::uuid(),
                'group_id' => $workspace->group_id,
                'sheet_id' => null,
                'user_id' => $actor->id,
                'action' => $action,
                'cell_range' => null,
                'old_value' => $change['old_value'],
                'new_value' => $change['saved_value'],
                'details' => json_encode($details, JSON_THROW_ON_ERROR),
                'committed_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            $companyActivities[] = [
                'user_id' => $actor->id,
                'user_name' => $actor->name,
                'action' => $action,
                'resource_type' => class_basename($workspace),
                'resource_id' => (string) $workspace->getKey(),
                'description' => $description,
                'properties' => json_encode(
                    \App\Services\ActivityLogger::sanitize($details + [
                        'old_value' => $change['old_value'],
                        'new_value' => $change['saved_value'],
                    ]),
                    JSON_THROW_ON_ERROR
                ),
                'created_at' => $companyLogTime,
            ];
        }

        foreach (array_chunk($spreadsheetActivities, 50) as $activityChunk) {
            DB::table('spreadsheet_activities')->insert($activityChunk);
        }
        foreach (array_chunk($companyActivities, 50) as $activityChunk) {
            DB::table('company_activity_logs')->insert($activityChunk);
        }
    }

    private function recordActivity(
        MonthlyWorkspace $workspace,
        \App\Models\User $actor,
        string $action,
        string $description,
        mixed $oldValue,
        mixed $newValue,
        array $details
    ): void {
        $details += [
            'module' => 'uang_makan',
            'workspace' => 'Uang Makan',
            'year' => $this->workspaceYear,
            'month' => $this->workspaceMonth,
        ];

        app(\App\Services\SpreadsheetActivityRecorder::class)->recordWorkspace(
            $actor,
            $workspace->group,
            $action,
            $oldValue,
            $newValue,
            $details
        );
        \App\Services\ActivityLogger::log(
            $action,
            $description,
            $workspace,
            $details + ['old_value' => $oldValue, 'new_value' => $newValue],
            $actor
        );
    }

    private function tableVersionCacheKey(int $workspaceId, int $tableId): string
    {
        return "meal_allowance_tbl_ver:{$workspaceId}:{$tableId}";
    }

    private function resolveActorRole(MonthlyWorkspace $workspace, \App\Models\User $actor): string
    {
        if ($workspace->group && $workspace->group->operational_year === null) {
            return $workspace->group->getMemberRole($actor->id) ?? 'admin';
        }

        return $actor->isOwner() ? 'leader' : 'admin';
    }

    private function normalizePrice(string $value): string
    {
        $value = str_ireplace(['Rp', ' '], '', trim($value));
        if ($value === '') {
            return '';
        }

        if (str_contains($value, ',')) {
            $value = str_replace('.', '', $value);
            return str_replace(',', '.', $value);
        }

        if (substr_count($value, '.') === 1) {
            $decimalPlaces = strlen(substr(strrchr($value, '.'), 1));
            if ($decimalPlaces !== 2) {
                return str_replace('.', '', $value);
            }
        } elseif (substr_count($value, '.') > 1) {
            return str_replace('.', '', $value);
        }

        return $value;
    }

    private function ensureInitialTable(MonthlyWorkspace $workspace): void
    {
        if ($workspace->mealAllowanceTables()->exists()) {
            return;
        }

        DB::transaction(function () use ($workspace): void {
            MonthlyWorkspace::query()->whereKey($workspace->id)->lockForUpdate()->firstOrFail();
            if (!$workspace->mealAllowanceTables()->exists()) {
                MealAllowanceTable::create([
                    'monthly_workspace_id' => $workspace->id,
                    'position' => 1,
                ]);
            }
        });
    }

    private function authorizeWorkspace(): MonthlyWorkspace
    {
        $user = Auth::user();
        abort_unless($user, 403);

        $relations = $user->isOwner()
            ? ['year:id,year,is_archived']
            : ['year:id,year,is_archived,password,password_version', 'group:id,name,operational_year,operational_month,created_by,password'];

        $workspace = MonthlyWorkspace::select(['id', 'year_id', 'group_id', 'month'])
            ->with($relations)
            ->findOrFail($this->monthlyWorkspaceId);

        if ($user->isAdmin()) {
            abort_unless($workspace->group?->isMember($user->id), 403);
            abort_if($workspace->year?->isArchived(), 403, 'Workspace tahun ini telah diarsipkan.');
            abort_unless($workspace->year?->isUnlockedForUser($user->id), 403, 'Masukkan password ruang kerja sebelum mengakses datanya.');
            abort_unless($workspace->group?->isUnlockedForSession(), 403, 'Masukkan password ruang kerja sebelum mengakses datanya.');
        }

        return $workspace;
    }

    public function render()
    {
        return view('livewire.meal-allowance-workspace', [
            'workspaceYear' => $this->workspaceYear,
            'workspaceMonth' => $this->workspaceMonth,
        ]);
    }
}
