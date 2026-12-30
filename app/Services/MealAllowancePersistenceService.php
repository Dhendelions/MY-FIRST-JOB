<?php

namespace App\Services;

use App\Events\MealAllowanceUpdated;
use App\Models\MealAllowanceEntry;
use App\Models\MealAllowanceTable;
use App\Models\MonthlyWorkspace;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class MealAllowancePersistenceService
{
    public const EDITABLE_FIELDS = ['purchase_date', 'item_name', 'quantity_kg', 'price'];

    public const COL_LETTERS = [
        'purchase_date' => 'A',
        'item_name' => 'B',
        'quantity_kg' => 'C',
        'price' => 'D',
    ];

    public function authorizeWorkspace(int $monthlyWorkspaceId, User $user): MonthlyWorkspace
    {
        $relations = $user->isOwner()
            ? ['year:id,year,is_archived']
            : ['year:id,year,is_archived,password,password_version', 'group:id,name,operational_year,operational_month,created_by,password'];

        $workspace = MonthlyWorkspace::select(['id', 'year_id', 'group_id', 'month'])
            ->with($relations)
            ->findOrFail($monthlyWorkspaceId);

        if ($user->isAdmin()) {
            abort_unless($workspace->group?->isMember($user->id), 403);
            abort_if($workspace->year?->isArchived(), 403, 'Workspace tahun ini telah diarsipkan.');
            abort_unless($workspace->year?->isUnlockedForUser($user->id), 403, 'Masukkan password ruang kerja sebelum mengakses datanya.');
            abort_unless($workspace->group?->isUnlockedForSession(), 403, 'Masukkan password ruang kerja sebelum mengakses datanya.');
        }

        return $workspace;
    }

    public function tableVersionCacheKey(int $workspaceId, int $tableId): string
    {
        return "meal_allowance_tbl_ver:{$workspaceId}:{$tableId}";
    }

    public function resolveActorRole(MonthlyWorkspace $workspace, User $actor): string
    {
        if ($workspace->group && $workspace->group->operational_year === null) {
            return $workspace->group->getMemberRole($actor->id) ?? 'admin';
        }

        return $actor->isOwner() ? 'leader' : 'admin';
    }

    public function normalizePrice(string $value): string
    {
        // Strip standard and non-breaking spaces (e.g. Intl.NumberFormat / copy-paste)
        $clean = preg_replace('/[\s\x{00A0}]+/u', '', trim($value)) ?? trim($value);
        if ($clean === '') {
            return '';
        }

        // Strip currency prefixes like "Rp", "Rp.", "IDR" before dot/comma logic
        $clean = preg_replace('/^(?:rp\.?|idr)+/i', '', $clean) ?? $clean;
        // Strip Indonesian trailing currency suffix like ",-" or "/-" without touching negative numbers
        $clean = preg_replace('/(?<=\d)(?:,|\/)?-+$/', '', $clean) ?? $clean;
        if ($clean === '') {
            return '';
        }

        if (str_contains($clean, ',')) {
            if (!str_contains($clean, '.') && preg_match('/^\d{1,3}(?:,\d{3})+$/', $clean)) {
                return str_replace(',', '', $clean);
            }
            $clean = str_replace('.', '', $clean);
            return str_replace(',', '.', $clean);
        }

        if (substr_count($clean, '.') === 1) {
            $decimalPlaces = strlen(substr(strrchr($clean, '.'), 1));
            if ($decimalPlaces !== 2) {
                return str_replace('.', '', $clean);
            }
        } elseif (substr_count($clean, '.') > 1) {
            return str_replace('.', '', $clean);
        }

        return $clean;
    }

    /**
     * Persist a batch of edited cells transactionally with optimistic locking,
     * bulk upserts, bulk audit logging, and a single broadcast per table.
     *
     * @param array<int, array{index: int, field: string, value: string, table_id: int, expected_version?: int|null}> $changes
     * @return array<string, mixed>
     */
    public function saveCells(MonthlyWorkspace $workspace, User $actor, array $changes): array
    {
        if ($changes === []) {
            return ['status' => 'success', 'saved' => [], 'acknowledged_keys' => []];
        }

        abort_if(count($changes) > 250, 422, 'Terlalu banyak perubahan dalam satu penyimpanan.');

        if ($workspace->year?->isArchived()) {
            return [
                'status' => 'locked',
                'error_message' => 'Periode telah diarsipkan dan bersifat hanya baca.',
            ];
        }

        $actorRole = $this->resolveActorRole($workspace, $actor);

        $prepared = [];
        $seen = [];
        foreach ($changes as $change) {
            $index = $change['index'] ?? null;
            $field = $change['field'] ?? null;
            $tableId = $change['table_id'] ?? null;
            $value = $change['value'] ?? null;

            abort_unless(is_int($index) || ctype_digit((string) $index), 422, 'Baris Uang Makan tidak valid.');
            abort_unless(is_string($field) && in_array($field, self::EDITABLE_FIELDS, true), 422, 'Kolom Uang Makan tidak valid.');
            abort_unless(is_int($tableId) || ctype_digit((string) $tableId), 422, 'Tabel Uang Makan tidak valid.');
            abort_unless($value === null || is_string($value), 422, 'Nilai Uang Makan tidak valid.');

            $index = (int) $index;
            $tableId = (int) $tableId;
            abort_unless($index >= 0 && $tableId > 0, 422, 'Baris Uang Makan tidak valid.');

            $key = "{$tableId}:{$index}:{$field}";
            abort_if(isset($seen[$key]), 422, 'Perubahan sel Uang Makan ganda tidak valid.');
            $seen[$key] = true;

            $value = trim((string) ($value ?? ''));
            $validationValue = $field === 'price' && $value !== ''
                ? $this->normalizePrice($value)
                : ($value === '' ? null : $value);
            $rules = match ($field) {
                'purchase_date' => ['nullable', 'string', 'max:50'],
                'item_name' => ['nullable', 'string', 'max:255'],
                'quantity_kg' => ['nullable', 'string', 'max:50'],
                'price' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            };
            $validator = Validator::make(['value' => $validationValue], ['value' => $rules], [
                'value.numeric' => 'Masukkan nominal harga yang valid (contoh: 15000 atau 15.000).',
                'value.min' => 'Nominal harga tidak boleh negatif.',
                'value.max' => 'Nilai melebihi batas maksimum yang diizinkan.',
            ]);
            if ($validator->fails()) {
                return [
                    'status' => 'invalid',
                    'error_key' => $key,
                    'error_message' => $validator->errors()->first('value'),
                ];
            }

            $expectedVersion = $change['expected_version'] ?? null;
            abort_unless(
                $expectedVersion === null || is_int($expectedVersion) || ctype_digit((string) $expectedVersion),
                422,
                'Versi perubahan Uang Makan tidak valid.'
            );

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
                ->get(['id', 'monthly_workspace_id', 'row_count'])
                ->keyBy('id');
            abort_unless($tables->count() === count($tableIds), 404);

            $tableVersionCacheKeys = [];
            foreach ($tableIds as $tid) {
                $tableVersionCacheKeys[$tid] = $this->tableVersionCacheKey($workspace->id, $tid);
            }
            $cachedMaps = Cache::many(array_values($tableVersionCacheKeys));
            $tableVersionMaps = [];
            foreach ($tableVersionCacheKeys as $tid => $cacheKey) {
                $rawMap = $cachedMaps[$cacheKey] ?? [];
                $tableVersionMaps[$tid] = is_array($rawMap) ? $rawMap : [];
            }

            $rowNumbersByTable = [];
            $conflicts = [];
            foreach ($prepared as $change) {
                $tid = $change['table_id'];
                $table = $tables->get($tid);
                abort_unless($table && $change['index'] < $table->row_count, 404);
                $subKey = "{$change['index']}:{$change['field']}";
                $currentVersion = (int) ($tableVersionMaps[$tid][$subKey] ?? 0);
                if ($change['expected_version'] !== null && $change['expected_version'] !== $currentVersion) {
                    $conflicts[] = $change + ['current_version' => $currentVersion];
                }
                $rowNumbersByTable[$tid][] = $change['index'] + 1;
            }
            if ($conflicts !== []) {
                return ['status' => 'conflict', 'conflicts' => $conflicts];
            }

            $entries = MealAllowanceEntry::query()
                ->select(['id', 'monthly_workspace_id', 'meal_allowance_table_id', 'row_number', 'purchase_date', 'item_name', 'quantity_kg', 'price'])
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
            $touchedTables = [];
            foreach ($prepared as $change) {
                $tid = $change['table_id'];
                $subKey = "{$change['index']}:{$change['field']}";
                $rowKey = "{$tid}:" . ($change['index'] + 1);
                $oldValue = $rows[$rowKey][$change['field']];
                $oldValue = $oldValue === null ? null : (string) $oldValue;
                $newValue = $change['new_value'] === null ? null : (string) $change['new_value'];
                if ($oldValue === $newValue) {
                    continue;
                }

                $rows[$rowKey][$change['field']] = $newValue;
                $nextVer = (int) ($tableVersionMaps[$tid][$subKey] ?? 0) + 1;
                $tableVersionMaps[$tid][$subKey] = $nextVer;
                $touchedTables[$tid] = true;

                $changed[] = $change + [
                    'old_value' => $oldValue,
                    'saved_value' => $newValue,
                    'version' => $nextVer,
                ];
            }

            if ($changed !== []) {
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

                $this->recordCellActivities($workspace, $actor, $actorRole, $changed);

                $cacheWrites = [];
                foreach (array_keys($touchedTables) as $tid) {
                    $cacheWrites[$tableVersionCacheKeys[$tid]] = $tableVersionMaps[$tid];
                }
                if ($cacheWrites !== []) {
                    Cache::putMany($cacheWrites, now()->addDays(7));
                }
            }

            $totals = $changed !== []
                ? DB::table('meal_allowance_entries')
                    ->whereIn('meal_allowance_table_id', $tableIds)
                    ->groupBy('meal_allowance_table_id')
                    ->selectRaw('meal_allowance_table_id, COALESCE(SUM(price), 0) as total')
                    ->pluck('total', 'meal_allowance_table_id')
                    ->all()
                : [];
            foreach ($tableIds as $tid) {
                $totals[$tid] = (float) ($totals[$tid] ?? 0);
            }

            $saved = array_map(static function (array $change) use ($totals): array {
                $change['table_total'] = (float) ($totals[$change['table_id']] ?? 0);

                return $change;
            }, $changed);

            return [
                'status' => 'success',
                'saved' => $saved,
                'acknowledged_keys' => array_column($prepared, 'key'),
                'totals' => array_map(static fn ($total): float => (float) $total, $totals),
            ];
        });

        if ($result['status'] !== 'success') {
            return $result;
        }

        $saved = $result['saved'] ?? [];
        if ($saved !== []) {
            CompanyAnalyticsService::invalidateCache($workspace->year_id);

            $changesByTable = [];
            foreach ($saved as $change) {
                $tid = (int) $change['table_id'];
                $savedValue = (string) ($change['saved_value'] ?? '');
                $displayValue = $change['field'] === 'price' && $savedValue !== ''
                    ? 'Rp ' . number_format((float) $savedValue, 0, ',', '.')
                    : $savedValue;
                $changesByTable[$tid][] = [
                    'table_id' => $tid,
                    'index' => (int) $change['index'],
                    'field' => $change['field'],
                    'coord' => (self::COL_LETTERS[$change['field']] ?? 'A') . ($change['index'] + 2),
                    'value' => $savedValue,
                    'display_value' => $displayValue,
                    'table_total' => (float) ($result['totals'][$tid] ?? 0),
                    'version' => (int) $change['version'],
                ];
            }

            $editor = MealAllowanceUpdated::editorFromUser($actor);
            $savedAt = now()->format('H:i:s');
            foreach ($changesByTable as $tid => $tableChanges) {
                $first = $tableChanges[0];
                \App\Support\RealtimeBroadcaster::afterResponse(new MealAllowanceUpdated(
                    workspaceId: $workspace->id,
                    tableId: (int) $tid,
                    action: 'cell_saved',
                    index: $first['index'],
                    field: $first['field'],
                    coord: $first['coord'],
                    value: $first['value'],
                    displayValue: $first['display_value'],
                    tableTotal: (float) $first['table_total'],
                    version: $first['version'],
                    editor: $editor,
                    savedAt: $savedAt,
                    changes: $tableChanges,
                ));
            }
        }

        return [
            'status' => 'success',
            'saved' => $saved,
            'acknowledged_keys' => $result['acknowledged_keys'],
            'totals' => $result['totals'] ?? [],
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $changes
     */
    public function recordCellActivities(
        MonthlyWorkspace $workspace,
        User $actor,
        string $actorRole,
        array $changes
    ): void {
        $now = now();
        $companyLogTime = now('Asia/Jakarta');
        $yearNum = (int) ($workspace->year?->year ?? date('Y'));
        $monthNum = (int) $workspace->month;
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
                'year' => $yearNum,
                'month' => $monthNum,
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
                    ActivityLogger::sanitize($details + [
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
}
