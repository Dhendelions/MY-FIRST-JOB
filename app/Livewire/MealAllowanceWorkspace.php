<?php

namespace App\Livewire;

use App\Events\MealAllowanceUpdated;
use App\Models\MealAllowanceEntry;
use App\Models\MealAllowanceTable;
use App\Models\MonthlyWorkspace;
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
        $this->tables = [];
        $this->cellVersions = [];
        $versionKeys = [];
        foreach ($workspace->mealAllowanceTables()->with('entries')->get() as $table) {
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

            foreach ($rows as $idx => $r) {
                foreach (['purchase_date', 'item_name', 'quantity_kg', 'price'] as $f) {
                    $verKey = "{$table->id}:{$idx}:{$f}";
                    $versionKeys[$verKey] = $this->versionCacheKey($workspace->id, $table->id, $idx, $f);
                }
            }
        }

        $versions = Cache::many(array_values($versionKeys));
        foreach ($versionKeys as $versionKey => $cacheKey) {
            $version = (int) ($versions[$cacheKey] ?? 0);
            if ($version > 0) {
                $this->cellVersions[$versionKey] = $version;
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
                ['table_id' => $table->id, 'row_number' => (int) $table->row_count]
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
            $this->cellVersions["{$tableId}:" . ($newRowNumber - 1) . ":{$field}"] = 0;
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

        $table = $tableId === null
            ? $workspace->mealAllowanceTables()->firstOrFail()
            : $workspace->mealAllowanceTables()->whereKey($tableId)->firstOrFail();
        abort_unless($index < $table->row_count, 404);
        $tableIndex = collect($this->tables)->search(fn (array $item) => (int) $item['id'] === $table->id);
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
        $newValue = $field === 'price'
            ? ($validationValue === null ? null : number_format((float) $validationValue, 2, '.', ''))
            : ($value === '' ? null : $value);
        $result = DB::transaction(function () use ($workspace, $table, $index, $field, $expectedVersion, $newValue, $actor): array {
            $lockedTable = MealAllowanceTable::where('monthly_workspace_id', $workspace->id)
                ->whereKey($table->id)
                ->lockForUpdate()
                ->firstOrFail();
            abort_unless($index < $lockedTable->row_count, 404);

            $entry = MealAllowanceEntry::where('monthly_workspace_id', $workspace->id)
                ->where('meal_allowance_table_id', $lockedTable->id)
                ->where('row_number', $index + 1)
                ->lockForUpdate()
                ->first();
            $cacheKey = $this->versionCacheKey($workspace->id, $lockedTable->id, $index, $field);
            $currentVersion = (int) Cache::get($cacheKey, 0);
            if ($expectedVersion !== null && $expectedVersion !== $currentVersion) {
                return ['conflict' => true, 'current_version' => $currentVersion];
            }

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
                    ['table_id' => $lockedTable->id, 'row_number' => $index + 1, 'field' => $field]
                );
            }

            $savedValue = $changed ? $normalizedNewValue : $oldValue;
            $nextVersion = $changed ? $currentVersion + 1 : $currentVersion;
            if ($changed) {
                Cache::put($cacheKey, $nextVersion, now()->addDays(7));
            }

            return [
                'conflict' => false,
                'changed' => $changed,
                'saved_value' => $savedValue ?? '',
                'total' => (float) MealAllowanceEntry::where('meal_allowance_table_id', $lockedTable->id)->sum('price'),
                'version' => $nextVersion,
            ];
        });

        if ($result['conflict']) {
            $this->loadRows();
            $this->dispatch('meal-allowance-conflict', tableId: $table->id, index: $index, field: $field, currentVersion: $result['current_version']);
            $this->dispatch('toast', message: 'Konflik edit: sel ini baru saja diperbarui pengguna lain. Data terbaru telah dimuat.', type: 'warning');
            return false;
        }

        $savedVal = (string) $result['saved_value'];
        $this->tables[$tableIndex]['rows'][$index][$field] = $savedVal;
        $this->tables[$tableIndex]['total'] = $result['total'];
        if ($tableIndex === 0) {
            $this->rows = $this->tables[$tableIndex]['rows'];
            $this->total = $this->tables[$tableIndex]['total'];
        }

        $nextVersion = (int) $result['version'];
        $verKey = "{$table->id}:{$index}:{$field}";
        $this->cellVersions[$verKey] = $nextVersion;

        $displayVal = $field === 'price' && $savedVal !== ''
            ? 'Rp ' . number_format((float) $savedVal, 0, ',', '.')
            : $savedVal;
        $colLetters = ['purchase_date' => 'A', 'item_name' => 'B', 'quantity_kg' => 'C', 'price' => 'D'];
        $coord = ($colLetters[$field] ?? 'A') . ($index + 2);

        if ($result['changed']) {
            \App\Support\RealtimeBroadcaster::afterResponse(new MealAllowanceUpdated(
                workspaceId: $workspace->id,
                tableId: $table->id,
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

        abort_if(count($changes) > 250, 422, 'Terlalu banyak perubahan dalam satu penyimpanan.');

        $workspace = $this->workspaceRecord ?? $this->authorizeWorkspace();
        if ($workspace->year?->isArchived()) {
            $this->isLocked = true;
            $this->dispatch('toast', message: 'Periode telah diarsipkan dan bersifat hanya baca.', type: 'error');

            return ['status' => 'locked'];
        }

        $actor = Auth::user();
        abort_unless($actor, 403);
        $actorRole = $workspace->group?->getMemberRole($actor->id) ?? 'admin';

        $prepared = [];
        $seen = [];
        foreach ($changes as $change) {
            $index = $change['index'] ?? null;
            $field = $change['field'] ?? null;
            $tableId = $change['table_id'] ?? null;
            $value = $change['value'] ?? null;

            abort_unless(is_int($index) || ctype_digit((string) $index), 422, 'Baris Uang Makan tidak valid.');
            abort_unless(is_string($field) && in_array($field, ['purchase_date', 'item_name', 'quantity_kg', 'price'], true), 422, 'Kolom Uang Makan tidak valid.');
            abort_unless(is_int($tableId) || ctype_digit((string) $tableId), 422, 'Tabel Uang Makan tidak valid.');
            abort_unless(is_string($value), 422, 'Nilai Uang Makan tidak valid.');

            $index = (int) $index;
            $tableId = (int) $tableId;
            abort_unless($index >= 0 && $tableId > 0, 422, 'Baris Uang Makan tidak valid.');

            $key = "{$tableId}:{$index}:{$field}";
            abort_if(isset($seen[$key]), 422, 'Perubahan sel Uang Makan ganda tidak valid.');
            $seen[$key] = true;

            $value = trim($value);
            $validationValue = $field === 'price' && $value !== ''
                ? $this->normalizePrice($value)
                : ($value === '' ? null : $value);
            $rules = match ($field) {
                'purchase_date' => ['nullable', 'string', 'max:50'],
                'item_name' => ['nullable', 'string', 'max:255'],
                'quantity_kg' => ['nullable', 'string', 'max:50'],
                'price' => ['nullable', 'numeric', 'min:0'],
            };
            $validator = Validator::make(['value' => $validationValue], ['value' => $rules], [
                'value.numeric' => 'Masukkan angka yang valid.',
                'value.min' => 'Nilai tidak boleh negatif.',
                'value.max' => 'Nilai melebihi panjang yang diizinkan.',
            ]);
            if ($validator->fails()) {
                $this->addError('value', $validator->errors()->first('value'));

                return ['status' => 'invalid'];
            }

            $expectedVersion = $change['expected_version'] ?? null;
            abort_unless($expectedVersion === null || is_int($expectedVersion) || ctype_digit((string) $expectedVersion), 422, 'Versi perubahan Uang Makan tidak valid.');

            $prepared[] = [
                'key' => $key,
                'index' => $index,
                'field' => $field,
                'table_id' => $tableId,
                'expected_version' => $expectedVersion === null ? null : (int) $expectedVersion,
                'new_value' => $field === 'price'
                    ? ($validationValue === null ? null : number_format((float) $validationValue, 2, '.', ''))
                    : ($value === '' ? null : $value),
            ];
        }

        $result = DB::transaction(function () use ($workspace, $actor, $actorRole, $prepared): array {
            $tableIds = array_values(array_unique(array_column($prepared, 'table_id')));
            sort($tableIds);
            $tables = MealAllowanceTable::query()
                ->where('monthly_workspace_id', $workspace->id)
                ->whereIn('id', $tableIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
            abort_unless($tables->count() === count($tableIds), 404);

            $versionKeys = [];
            $rowNumbersByTable = [];
            foreach ($prepared as $change) {
                $table = $tables->get($change['table_id']);
                abort_unless($table && $change['index'] < $table->row_count, 404);
                $versionKeys[$change['key']] = $this->versionCacheKey(
                    $workspace->id,
                    $change['table_id'],
                    $change['index'],
                    $change['field']
                );
                $rowNumbersByTable[$change['table_id']][] = $change['index'] + 1;
            }

            $versions = Cache::many(array_values($versionKeys));
            $conflicts = [];
            foreach ($prepared as $change) {
                $currentVersion = (int) ($versions[$versionKeys[$change['key']]] ?? 0);
                if ($change['expected_version'] !== null && $change['expected_version'] !== $currentVersion) {
                    $conflicts[] = $change + ['current_version' => $currentVersion];
                }
            }
            if ($conflicts !== []) {
                return ['status' => 'conflict', 'conflicts' => $conflicts];
            }

            $entries = MealAllowanceEntry::query()
                ->where('monthly_workspace_id', $workspace->id)
                ->whereIn('meal_allowance_table_id', $tableIds)
                ->where(function ($query) use ($rowNumbersByTable): void {
                    foreach ($rowNumbersByTable as $tableId => $rowNumbers) {
                        $query->orWhere(function ($tableQuery) use ($tableId, $rowNumbers): void {
                            $tableQuery->where('meal_allowance_table_id', $tableId)
                                ->whereIn('row_number', array_values(array_unique($rowNumbers)));
                        });
                    }
                })
                ->lockForUpdate()
                ->get()
                ->keyBy(fn (MealAllowanceEntry $entry) => "{$entry->meal_allowance_table_id}:{$entry->row_number}");

            $rows = [];
            foreach ($prepared as $change) {
                $rowNumber = $change['index'] + 1;
                $rowKey = "{$change['table_id']}:{$rowNumber}";
                if (!isset($rows[$rowKey])) {
                    $entry = $entries->get($rowKey);
                    $rows[$rowKey] = [
                        'id' => $entry?->id,
                        'monthly_workspace_id' => $workspace->id,
                        'meal_allowance_table_id' => $change['table_id'],
                        'row_number' => $rowNumber,
                        'purchase_date' => $entry?->purchase_date,
                        'item_name' => $entry?->item_name,
                        'quantity_kg' => $entry?->quantity_kg,
                        'price' => $entry?->price === null ? null : (string) $entry->price,
                    ];
                }
            }

            $changed = [];
            foreach ($prepared as $change) {
                $rowKey = "{$change['table_id']}:" . ($change['index'] + 1);
                $oldValue = $rows[$rowKey][$change['field']];
                $oldValue = $oldValue === null ? null : (string) $oldValue;
                $newValue = $change['new_value'] === null ? null : (string) $change['new_value'];
                if ($oldValue === $newValue) {
                    continue;
                }

                $rows[$rowKey][$change['field']] = $newValue;
                $changed[] = $change + [
                    'old_value' => $oldValue,
                    'saved_value' => $newValue,
                    'version' => (int) ($versions[$versionKeys[$change['key']]] ?? 0) + 1,
                ];
            }

            $deleteIds = [];
            $upserts = [];
            $now = now();
            foreach ($rows as $row) {
                $isEmpty = $row['purchase_date'] === null
                    && trim((string) $row['item_name']) === ''
                    && $row['quantity_kg'] === null
                    && $row['price'] === null;
                if ($isEmpty) {
                    if ($row['id'] !== null) {
                        $deleteIds[] = $row['id'];
                    }
                    continue;
                }

                $upserts[] = [
                    'monthly_workspace_id' => $row['monthly_workspace_id'],
                    'meal_allowance_table_id' => $row['meal_allowance_table_id'],
                    'row_number' => $row['row_number'],
                    'purchase_date' => $row['purchase_date'],
                    'item_name' => $row['item_name'],
                    'quantity_kg' => $row['quantity_kg'],
                    'price' => $row['price'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if ($deleteIds !== []) {
                DB::table('meal_allowance_entries')->whereIn('id', $deleteIds)->delete();
            }
            foreach (array_chunk($upserts, 100) as $upsertChunk) {
                DB::table('meal_allowance_entries')->upsert(
                    $upsertChunk,
                    ['meal_allowance_table_id', 'row_number'],
                    ['monthly_workspace_id', 'purchase_date', 'item_name', 'quantity_kg', 'price', 'updated_at']
                );
            }

            $versionUpdates = [];
            foreach ($changed as $change) {
                $versionUpdates[$versionKeys[$change['key']]] = $change['version'];
            }
            if ($changed !== []) {
                $this->recordCellActivities($workspace, $actor, $actorRole, $changed);
            }
            if ($versionUpdates !== []) {
                Cache::putMany($versionUpdates, now()->addDays(7));
            }

            $totals = DB::table('meal_allowance_entries')
                ->whereIn('meal_allowance_table_id', $tableIds)
                ->groupBy('meal_allowance_table_id')
                ->selectRaw('meal_allowance_table_id, COALESCE(SUM(price), 0) as total')
                ->pluck('total', 'meal_allowance_table_id')
                ->all();

            $saved = array_map(static function (array $change) use ($totals): array {
                $change['table_total'] = (float) ($totals[$change['table_id']] ?? 0);

                return $change;
            }, $changed);

            return [
                'status' => 'success',
                'saved' => $saved,
                'totals' => array_map(static fn ($total): float => (float) $total, $totals),
            ];
        });

        if ($result['status'] === 'conflict') {
            $firstConflict = $result['conflicts'][0];
            $this->dispatch(
                'meal-allowance-conflict',
                tableId: $firstConflict['table_id'],
                index: $firstConflict['index'],
                field: $firstConflict['field'],
                currentVersion: $firstConflict['current_version']
            );

            return $result;
        }

        $saved = $result['saved'] ?? [];
        if ($saved === []) {
            return ['status' => 'success', 'saved' => []];
        }

        // Query-builder upserts deliberately bypass model events, so invalidate
        // analytics exactly once for the committed batch instead of once per cell.
        \App\Services\CompanyAnalyticsService::invalidateCache($workspace->year_id);

        foreach ($saved as $change) {
            $tableIndex = collect($this->tables)->search(
                fn (array $item) => (int) $item['id'] === (int) $change['table_id']
            );
            if ($tableIndex === false) {
                continue;
            }
            $this->tables[$tableIndex]['rows'][$change['index']][$change['field']] = (string) ($change['saved_value'] ?? '');
            $this->tables[$tableIndex]['total'] = (float) ($result['totals'][$change['table_id']] ?? 0);
            $this->cellVersions[$change['key']] = (int) $change['version'];
        }
        if (isset($this->tables[0])) {
            $this->rows = $this->tables[0]['rows'];
            $this->total = (float) $this->tables[0]['total'];
        }

        foreach ($saved as $change) {
            $savedValue = (string) ($change['saved_value'] ?? '');
            $displayValue = $change['field'] === 'price' && $savedValue !== ''
                ? 'Rp ' . number_format((float) $savedValue, 0, ',', '.')
                : $savedValue;
            $colLetters = ['purchase_date' => 'A', 'item_name' => 'B', 'quantity_kg' => 'C', 'price' => 'D'];
            $tableTotal = (float) ($result['totals'][$change['table_id']] ?? 0);

            \App\Support\RealtimeBroadcaster::afterResponse(new MealAllowanceUpdated(
                workspaceId: $workspace->id,
                tableId: (int) $change['table_id'],
                action: 'cell_saved',
                index: (int) $change['index'],
                field: $change['field'],
                coord: ($colLetters[$change['field']] ?? 'A') . ($change['index'] + 2),
                value: $savedValue,
                displayValue: $displayValue,
                tableTotal: $tableTotal,
                version: (int) $change['version'],
                editor: MealAllowanceUpdated::editorFromUser($actor),
                savedAt: now()->format('H:i:s'),
            ));
        }

        $this->resetValidation();
        $this->dispatch('refreshActivityHistory');
        $this->dispatch('toast', message: 'Data Uang Makan tersimpan.', type: 'success');
        // The browser updates just the saved cells below. Avoiding a full table
        // render is important when a workspace contains many dynamic rows.
        $this->skipRender();

        return ['status' => 'success', 'saved' => $saved];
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

            $versionCacheKeys = [];
            for ($rowIndex = $index; $rowIndex < $oldRowCount; $rowIndex++) {
                foreach (['purchase_date', 'item_name', 'quantity_kg', 'price'] as $field) {
                    $versionCacheKeys["{$rowIndex}:{$field}"] = $this->versionCacheKey($workspace->id, $table->id, $rowIndex, $field);
                }
            }
            $currentVersions = Cache::many(array_values($versionCacheKeys));
            $versionUpdates = [];
            foreach ($versionCacheKeys as $versionKey => $cacheKey) {
                $versionUpdates[$cacheKey] = (int) ($currentVersions[$cacheKey] ?? 0) + 1;
            }
            Cache::putMany($versionUpdates, now()->addDays(7));

            $total = (float) MealAllowanceEntry::where('meal_allowance_table_id', $table->id)->sum('price');
            $this->recordActivity(
                $workspace,
                $actor,
                'meal_allowance_row_deleted',
                "Baris {$rowNumber} dihapus dari workspace Uang Makan.",
                $deletedValues,
                ['row_count' => (int) $table->row_count],
                ['table_id' => $table->id, 'row_number' => $rowNumber, 'shifted_rows' => $shiftedRows]
            );

            return [
                'table_id' => $table->id,
                'total' => $total,
                'row_count' => (int) $table->row_count,
                'versions' => $versionUpdates,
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
        foreach ($result['versions'] as $cacheKey => $version) {
            $parts = explode(':', $cacheKey);
            $field = array_pop($parts);
            $rowIndex = (int) array_pop($parts);
            $this->cellVersions["{$result['table_id']}:{$rowIndex}:{$field}"] = (int) $version;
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

    private function versionCacheKey(int $workspaceId, int $tableId, int $index, string $field): string
    {
        return "meal_allowance_ver:{$workspaceId}:{$tableId}:{$index}:{$field}";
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
        $workspace = MonthlyWorkspace::with(['year', 'group'])->findOrFail($this->monthlyWorkspaceId);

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
