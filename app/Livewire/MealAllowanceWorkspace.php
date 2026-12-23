<?php

namespace App\Livewire;

use App\Models\MealAllowanceEntry;
use App\Models\MonthlyWorkspace;
use Illuminate\Support\Facades\Auth;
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

    public array $rows = [];
    public bool $isLocked = false;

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

        $entries = MealAllowanceEntry::where('monthly_workspace_id', $workspace->id)
            ->orderBy('row_number')
            ->get()
            ->keyBy('row_number');

        $this->rows = [];
        for ($rowNumber = 1; $rowNumber <= 10; $rowNumber++) {
            $entry = $entries->get($rowNumber);
            $this->rows[$rowNumber - 1] = [
                'row_number' => $rowNumber,
                'purchase_date' => (string) ($entry?->purchase_date ?? ''),
                'item_name' => (string) ($entry?->item_name ?? ''),
                'quantity_kg' => (string) ($entry?->quantity_kg ?? ''),
                'price' => $entry?->price !== null ? (string) $entry->price : '',
            ];
        }
        $this->updateTotal($entries);
    }

    public function saveCell(int $index, string $field, string $value): bool
    {
        abort_unless($index >= 0 && $index < 10, 404);
        abort_unless(in_array($field, ['purchase_date', 'item_name', 'quantity_kg', 'price'], true), 404);

        $workspace = $this->workspaceRecord ?? $this->authorizeWorkspace();
        if ($workspace->year?->isArchived()) {
            $this->isLocked = true;
            $this->dispatch('toast', message: 'Periode telah diarsipkan dan bersifat hanya baca.', type: 'error');
            return false;
        }

        $value = trim($value);
        $entry = MealAllowanceEntry::firstOrNew([
            'monthly_workspace_id' => $workspace->id,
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

        $this->rows[$index][$field] = match ($field) {
            'purchase_date' => (string) ($entry->purchase_date ?? ''),
            'item_name' => (string) ($entry->item_name ?? ''),
            'quantity_kg' => (string) ($entry->quantity_kg ?? ''),
            'price' => (string) ($entry->price ?? ''),
        };
        $this->total = (float) MealAllowanceEntry::where('monthly_workspace_id', $workspace->id)->sum('price');
        $this->resetValidation();
        $this->dispatch('toast', message: 'Data Uang Makan tersimpan.', type: 'success');
        return true;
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

    private function updateTotal($entries): void
    {
        $this->total = (float) $entries->sum(fn (MealAllowanceEntry $entry) => (float) ($entry->price ?? 0));
    }

    public float $total = 0;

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
