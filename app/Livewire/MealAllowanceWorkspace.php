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
                    $this->cellVersions[$verKey] = (int) Cache::get($this->versionCacheKey($workspace->id, $table->id, $idx, $f), 0);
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
        DB::transaction(function () use ($workspace, $tableId): void {
            $table = MealAllowanceTable::where('monthly_workspace_id', $workspace->id)
                ->whereKey($tableId)
                ->lockForUpdate()
                ->firstOrFail();
            $table->increment('row_count');
        });

        $this->loadRows();
        $newTableId = (int) ($this->tables[array_key_last($this->tables)]['id'] ?? $tableId);
        rescue(function () use ($workspace, $newTableId): void {
            broadcast(new MealAllowanceUpdated(
                workspaceId: $workspace->id,
                tableId: $newTableId,
                action: 'row_added',
                index: null,
                field: null,
                coord: null,
                value: '',
                displayValue: '',
                tableTotal: (float) ($this->tables[array_key_last($this->tables)]['total'] ?? 0),
                version: 1,
                editor: MealAllowanceUpdated::editorFromUser(Auth::user()),
                savedAt: now()->format('H:i:s'),
            ))->toOthers();
        }, report: false);
        $this->dispatch('toast', message: 'Tabel Uang Makan baru ditambahkan.', type: 'success');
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

        $cacheKey = $this->versionCacheKey($workspace->id, $table->id, $index, $field);
        $verKey = "{$table->id}:{$index}:{$field}";
        $currentVersion = (int) Cache::get($cacheKey, 0);
        if ($expectedVersion !== null && $expectedVersion !== $currentVersion) {
            $this->loadRows();
            $this->dispatch('meal-allowance-conflict', tableId: $table->id, index: $index, field: $field, currentVersion: $currentVersion);
            $this->dispatch('toast', message: 'Konflik edit: sel ini baru saja diperbarui pengguna lain. Data terbaru telah dimuat.', type: 'warning');
            return false;
        }

        $value = trim($value);
        $entry = MealAllowanceEntry::firstOrNew([
            'monthly_workspace_id' => $workspace->id,
            'meal_allowance_table_id' => $table->id,
            'row_number' => $index + 1,
        ]);
        if ($value === '' && (!$entry->exists || $entry->{$field} === null)) {
            return true;
        }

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

        if ($field === 'price') {
            $entry->{$field} = $validationValue === '' || $validationValue === null
                ? null
                : number_format((float) $validationValue, 2, '.', '');
        } else {
            $entry->{$field} = $value === '' ? null : $value;
        }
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

        $savedVal = match ($field) {
            'purchase_date' => (string) ($entry->purchase_date ?? ''),
            'item_name' => (string) ($entry->item_name ?? ''),
            'quantity_kg' => (string) ($entry->quantity_kg ?? ''),
            'price' => (string) ($entry->price ?? ''),
        };
        $this->tables[$tableIndex]['rows'][$index][$field] = $savedVal;
        $this->tables[$tableIndex]['total'] = (float) MealAllowanceEntry::where('meal_allowance_table_id', $table->id)->sum('price');
        if ($tableIndex === 0) {
            $this->rows = $this->tables[$tableIndex]['rows'];
            $this->total = $this->tables[$tableIndex]['total'];
        }

        $nextVersion = $currentVersion + 1;
        Cache::put($cacheKey, $nextVersion, now()->addDays(7));
        $this->cellVersions[$verKey] = $nextVersion;

        $displayVal = $field === 'price' && $savedVal !== ''
            ? 'Rp ' . number_format((float) $savedVal, 0, ',', '.')
            : $savedVal;
        $colLetters = ['purchase_date' => 'A', 'item_name' => 'B', 'quantity_kg' => 'C', 'price' => 'D'];
        $coord = ($colLetters[$field] ?? 'A') . ($index + 2);

        rescue(function () use ($workspace, $table, $index, $field, $coord, $savedVal, $displayVal, $tableIndex, $nextVersion): void {
            broadcast(new MealAllowanceUpdated(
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
                editor: MealAllowanceUpdated::editorFromUser(Auth::user()),
                savedAt: now()->format('H:i:s'),
            ))->toOthers();
        }, report: false);

        $this->resetValidation();
        $this->dispatch('toast', message: 'Data Uang Makan tersimpan.', type: 'success');
        return true;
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
