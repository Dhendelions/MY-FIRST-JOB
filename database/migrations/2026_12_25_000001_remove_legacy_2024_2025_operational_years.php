<?php

use App\Models\FisheriesGroup;
use App\Models\MonthlyWorkspace;
use App\Models\OperationalYear;
use App\Services\CompanyAnalyticsService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const LEGACY_YEARS_TO_REMOVE = [2024, 2025];

    /**
     * Safely remove operational years 2024 and 2025 along with only their owned
     * monthly workspaces and spreadsheets, without touching 2026+ or any unrelated tables.
     */
    public function up(): void
    {
        if (!Schema::hasTable('operational_years')) {
            return;
        }

        DB::transaction(function () {
            $years = OperationalYear::query()
                ->whereIn('year', self::LEGACY_YEARS_TO_REMOVE)
                ->get();

            if ($years->isEmpty() && (!Schema::hasTable('fisheries_groups') || !FisheriesGroup::whereIn('operational_year', self::LEGACY_YEARS_TO_REMOVE)->exists())) {
                return;
            }

            $groupIds = [];

            if ($years->isNotEmpty() && Schema::hasTable('monthly_workspaces')) {
                $groupIds = MonthlyWorkspace::query()
                    ->whereIn('year_id', $years->pluck('id')->all())
                    ->pluck('group_id')
                    ->filter()
                    ->map(fn ($id) => (int) $id)
                    ->all();
            }

            if (Schema::hasTable('fisheries_groups')) {
                $legacyYearGroups = FisheriesGroup::query()
                    ->whereIn('operational_year', self::LEGACY_YEARS_TO_REMOVE)
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->all();

                $groupIds = array_values(array_unique(array_merge($groupIds, $legacyYearGroups)));

                if ($groupIds !== []) {
                    FisheriesGroup::query()->whereIn('id', $groupIds)->delete();
                }
            }

            if ($years->isNotEmpty()) {
                OperationalYear::query()
                    ->whereIn('id', $years->pluck('id')->all())
                    ->delete();
            }
        });

        if (class_exists(CompanyAnalyticsService::class)) {
            CompanyAnalyticsService::invalidateCache();
        }
    }

    /**
     * Legacy sample years 2024 and 2025 are intentionally not re-seeded on rollback.
     */
    public function down(): void
    {
        // Deliberate no-op: avoids re-creating deprecated 2024/2025 operational workspaces.
    }
};
