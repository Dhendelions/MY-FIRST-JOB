<?php

namespace App\Services;

use App\Models\MealAllowanceEntry;
use App\Models\MealAllowanceTable;
use App\Models\OperationalYear;
use App\Models\PayrollEmployee;
use App\Models\PayrollPeriod;
use App\Models\PayrollRecord;
use App\Models\SpreadsheetCell;
use App\Models\SpreadsheetColumn;
use App\Models\SpreadsheetRow;
use App\Models\SpreadsheetSheet;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CompanyAnalyticsService
{
    private const CACHE_TTL_SECONDS = 900;
    private const CACHE_VERSION_KEY = 'company_analytics:ver:global';

    /**
     * In-request memoization cache to avoid duplicate work across tabs/methods.
     *
     * @var array<string, mixed>
     */
    private static array $memo = [];

    /**
     * Current global analytics cache version token.
     */
    public static function getCacheVersion(): int
    {
        return (int) Cache::get(self::CACHE_VERSION_KEY, 1);
    }

    /**
     * Invalidate all cached analytics datasets after Payroll or Analisa updates.
     */
    public static function invalidateCache(?int $yearId = null): void
    {
        self::$memo = [];

        $next = self::getCacheVersion() + 1;
        Cache::forever(self::CACHE_VERSION_KEY, $next);

        if ($yearId !== null) {
            Cache::forever("company_analytics:ver:y{$yearId}", ((int) Cache::get("company_analytics:ver:y{$yearId}", 1)) + 1);
        }
    }

    /**
     * Get company-wide overview aggregating all operational years and selected year/month.
     */
    public function getCompanyOverview(?int $yearNumber = null, ?int $monthFilter = null, ?User $viewer = null): array
    {
        $includePayroll = $viewer === null || ($viewer->isOwner() && $viewer->isActive());

        $allYears = OperationalYear::with(['monthlyWorkspaces.group.sheets'])
            ->orderBy('year', 'desc')
            ->get();

        if ($allYears->isEmpty()) {
            return [
                'has_years' => false,
                'all_years' => collect(),
                'selected_year' => null,
                'selected_month' => $monthFilter,
                'yearly_trends' => [],
                'financial_summary' => $this->emptyFinancialSummary(),
                'operational_summary' => $this->emptyOperationalSummary(),
                'payroll_overview' => $includePayroll ? $this->emptyPayrollOverview() : null,
                'meal_allowance_overview' => $this->emptyMealAllowanceOverview(),
                'monthly_breakdown' => [],
            ];
        }

        $selectedYear = $yearNumber
            ? ($allYears->firstWhere('year', $yearNumber) ?? $allYears->first())
            : $allYears->first();

        $yearlyTrends = $this->calculateYearlyTrends($allYears);
        $yearMetrics = $this->calculateYearMetrics($selectedYear, $monthFilter);

        return [
            'has_years' => true,
            'all_years' => $allYears,
            'selected_year' => $selectedYear,
            'selected_month' => $monthFilter,
            'yearly_trends' => $yearlyTrends,
            'financial_summary' => $yearMetrics['financial_summary'],
            'operational_summary' => $yearMetrics['operational_summary'],
            'payroll_overview' => $includePayroll ? $yearMetrics['payroll_overview'] : null,
            'meal_allowance_overview' => $yearMetrics['meal_allowance_overview'],
            'monthly_breakdown' => $yearMetrics['monthly_breakdown'],
        ];
    }

    /**
     * Get detailed financial analytics for a specific operational year (and optional month).
     */
    public function getFinancialAnalytics(OperationalYear $year, ?int $monthFilter = null): array
    {
        $yearMetrics = $this->calculateYearMetrics($year, $monthFilter);

        return [
            'year' => $year->year,
            'selected_month' => $monthFilter,
            'is_archived' => $year->is_archived,
            'financial_summary' => $yearMetrics['financial_summary'],
            'monthly_breakdown' => $yearMetrics['monthly_breakdown'],
            'cost_composition' => $yearMetrics['cost_composition'],
            'recognition_audit' => $yearMetrics['recognition_audit'],
        ];
    }

    /**
     * Get detailed operational analytics for a specific operational year (and optional month).
     * Preserves all existing operational metrics and formulas unchanged.
     */
    public function getOperationalAnalytics(OperationalYear $year, ?int $monthFilter = null): array
    {
        $yearMetrics = $this->calculateYearMetrics($year, $monthFilter);

        return [
            'year' => $year->year,
            'selected_month' => $monthFilter,
            'is_archived' => $year->is_archived,
            'operational_summary' => $yearMetrics['operational_summary'],
            'monthly_breakdown' => $yearMetrics['monthly_breakdown'],
            'utilities_and_supplies' => $yearMetrics['utilities_and_supplies'],
        ];
    }

    /**
     * Get Owner-only dedicated Uang Makan Analytics using SQL aggregations and detailed monthly drawer entries.
     */
    public function getMealAllowanceAnalytics(OperationalYear $year, ?int $monthFilter = null, ?User $viewer = null): array
    {
        if ($viewer !== null) {
            $viewer->refresh();
            abort_unless($viewer->isOwner() && $viewer->isActive(), 403, 'Akses ditolak: Analitik Uang Makan hanya untuk Owner.');
        }

        $ver = self::getCacheVersion();
        $monthKey = $monthFilter ?? 'all';
        $cacheKey = "company_analytics:meal_allowance:y{$year->id}:m{$monthKey}:v{$ver}";

        if (isset(self::$memo[$cacheKey])) {
            return self::$memo[$cacheKey];
        }

        $result = Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, function () use ($year, $monthFilter) {
            $workspaces = $year->monthlyWorkspaces()->orderBy('month')->get();
            if ($workspaces->isEmpty() || !Schema::hasTable('meal_allowance_entries')) {
                return $this->emptyMealAllowanceAnalytics($year, $monthFilter);
            }

            $workspaceIds = $workspaces->pluck('id')->all();
            $aggregates = $this->loadMealAllowanceByWorkspaceForYear($workspaceIds);

            $tablesByWorkspace = Schema::hasTable('meal_allowance_tables')
                ? MealAllowanceTable::whereIn('monthly_workspace_id', $workspaceIds)
                    ->pluck('position', 'id')
                    ->all()
                : [];

            $entriesByWorkspace = MealAllowanceEntry::query()
                ->whereIn('monthly_workspace_id', $workspaceIds)
                ->orderBy('monthly_workspace_id')
                ->orderBy('meal_allowance_table_id')
                ->orderBy('row_number')
                ->get(['id', 'monthly_workspace_id', 'meal_allowance_table_id', 'row_number', 'purchase_date', 'item_name', 'quantity_kg', 'price'])
                ->groupBy('monthly_workspace_id');

            $monthlyBars = [];
            $monthlyRecap = [];
            $previousAmount = null;
            $scopedTotal = 0.0;
            $scopedEntries = 0;
            $scopedDays = 0;
            $scopedQuantityKg = 0.0;
            $scopedTables = 0;
            $scopedActiveMonths = [];

            foreach ($workspaces as $mw) {
                $agg = $aggregates[$mw->id] ?? [
                    'total_amount' => 0.0,
                    'entries_count' => 0,
                    'active_days' => 0,
                    'total_quantity_kg' => 0.0,
                    'tables_count' => 0,
                ];
                $amount = (float) $agg['total_amount'];
                $entriesCount = (int) $agg['entries_count'];
                $activeDays = (int) $agg['active_days'];
                $qtyKg = (float) $agg['total_quantity_kg'];
                $tablesCount = (int) $agg['tables_count'];
                $hasEntries = ($amount > 0 || $entriesCount > 0);

                $momPct = null;
                if ($previousAmount !== null && $previousAmount > 0 && $hasEntries) {
                    $momPct = round((($amount - $previousAmount) / $previousAmount) * 100, 1);
                } elseif ($previousAmount !== null && $previousAmount > 0 && !$hasEntries) {
                    $momPct = -100.0;
                }
                $previousAmount = $amount;

                $isSelectedMonth = ($monthFilter === null || (int) $mw->month === (int) $monthFilter);

                if ($isSelectedMonth) {
                    $scopedTotal += $amount;
                    $scopedEntries += $entriesCount;
                    $scopedDays += $activeDays;
                    $scopedQuantityKg += $qtyKg;
                    $scopedTables += $tablesCount;
                    if ($hasEntries) {
                        $scopedActiveMonths[] = [
                            'month' => (int) $mw->month,
                            'name' => $mw->name,
                            'total' => $amount,
                            'entries_count' => $entriesCount,
                            'active_days' => $activeDays,
                        ];
                    }
                }

                $status = !$hasEntries
                    ? 'Draft'
                    : ($year->is_archived ? 'Selesai' : 'Tercatat');

                $detailEntries = ($entriesByWorkspace->get($mw->id) ?? collect())
                    ->filter(function (MealAllowanceEntry $entry): bool {
                        return trim((string) $entry->purchase_date) !== ''
                            || trim((string) $entry->item_name) !== ''
                            || trim((string) $entry->quantity_kg) !== ''
                            || $entry->price !== null;
                    })
                    ->map(function (MealAllowanceEntry $entry) use ($tablesByWorkspace): array {
                        return [
                            'id' => $entry->id,
                            'table_position' => (int) ($tablesByWorkspace[$entry->meal_allowance_table_id] ?? 1),
                            'row_number' => (int) $entry->row_number,
                            'purchase_date' => (string) ($entry->purchase_date ?? '-'),
                            'item_name' => trim((string) $entry->item_name) !== '' ? (string) $entry->item_name : '-',
                            'quantity_kg' => trim((string) $entry->quantity_kg) !== '' ? (string) $entry->quantity_kg : '-',
                            'price' => (float) ($entry->price ?? 0),
                        ];
                    })
                    ->values()
                    ->all();

                $monthlyBars[] = [
                    'month' => (int) $mw->month,
                    'name' => $mw->name,
                    'short_name' => substr($mw->name, 0, 3),
                    'amount' => $amount,
                    'entries_count' => $entriesCount,
                    'active_days' => $activeDays,
                    'mom_pct' => $momPct,
                    'is_selected' => $isSelectedMonth,
                ];

                if ($isSelectedMonth) {
                    $monthlyRecap[] = [
                        'workspace_id' => $mw->id,
                        'month' => (int) $mw->month,
                        'name' => $mw->name,
                        'total_amount' => $amount,
                        'entries_count' => $entriesCount,
                        'active_days' => $activeDays,
                        'tables_count' => $tablesCount,
                        'total_quantity_kg' => round($qtyKg, 2),
                        'mom_pct' => $momPct,
                        'status' => $status,
                        'has_data' => $hasEntries,
                        'workspace_url' => route('meal-allowance.workspace', ['year' => $year->year, 'month' => $mw->month]),
                        'export_url' => route('meal-allowance.export', ['year' => $year->year, 'month' => $mw->month]),
                        'entries' => $detailEntries,
                    ];
                }
            }

            $activeCollection = collect($scopedActiveMonths);
            $activeCount = $activeCollection->count();
            $peak = $activeCollection->sortByDesc('total')->first();
            $lowest = $activeCollection->sortBy('total')->first();

            $averagePerMonth = $activeCount > 0 ? round($scopedTotal / $activeCount, 2) : 0.0;
            $averagePerEntry = $scopedEntries > 0 ? round($scopedTotal / $scopedEntries, 2) : 0.0;
            $averagePerDay = $scopedDays > 0 ? round($scopedTotal / $scopedDays, 2) : 0.0;

            $allYearActiveBars = collect($monthlyBars)->filter(fn ($b) => $b['amount'] > 0 || $b['entries_count'] > 0);
            $chartAverageLine = $allYearActiveBars->isNotEmpty()
                ? round($allYearActiveBars->sum('amount') / $allYearActiveBars->count(), 2)
                : 0.0;
            $chartMaxAmount = max(1.0, (float) collect($monthlyBars)->max('amount'), $chartAverageLine);

            return [
                'year' => $year->year,
                'selected_month' => $monthFilter,
                'is_archived' => $year->is_archived,
                'has_data' => ($scopedTotal > 0 || $scopedEntries > 0),
                'summary' => [
                    'total_amount' => $scopedTotal,
                    'average_per_month' => $averagePerMonth,
                    'active_months_count' => $activeCount,
                    'peak_month_name' => $peak['name'] ?? null,
                    'peak_month_amount' => (float) ($peak['total'] ?? 0.0),
                    'lowest_month_name' => $lowest['name'] ?? null,
                    'lowest_month_amount' => (float) ($lowest['total'] ?? 0.0),
                    'average_per_entry' => $averagePerEntry,
                    'average_per_day' => $averagePerDay,
                    'total_entries_count' => $scopedEntries,
                    'total_active_days' => $scopedDays,
                    'total_quantity_kg' => round($scopedQuantityKg, 2),
                    'tables_count' => $scopedTables,
                ],
                'chart' => [
                    'monthly_bars' => $monthlyBars,
                    'average_line' => $chartAverageLine,
                    'max_amount' => $chartMaxAmount,
                ],
                'monthly_recap' => $monthlyRecap,
            ];
        });

        self::$memo[$cacheKey] = $result;
        return $result;
    }

    /**
     * Load Meal Allowance aggregates grouped by monthly_workspace_id in two batched queries (Zero N+1).
     *
     * @param array<int, int> $workspaceIds
     * @return array<int, array<string, float|int>>
     */
    private function loadMealAllowanceByWorkspaceForYear(array $workspaceIds): array
    {
        if ($workspaceIds === [] || !Schema::hasTable('meal_allowance_entries')) {
            return [];
        }

        $tableCounts = Schema::hasTable('meal_allowance_tables')
            ? DB::table('meal_allowance_tables')
                ->whereIn('monthly_workspace_id', $workspaceIds)
                ->groupBy('monthly_workspace_id')
                ->selectRaw('monthly_workspace_id, COUNT(*) as tables_count')
                ->pluck('tables_count', 'monthly_workspace_id')
                ->all()
            : [];

        $entries = DB::table('meal_allowance_entries')
            ->whereIn('monthly_workspace_id', $workspaceIds)
            ->get(['monthly_workspace_id', 'purchase_date', 'item_name', 'quantity_kg', 'price'])
            ->groupBy('monthly_workspace_id');

        $out = [];
        foreach ($workspaceIds as $mwId) {
            $wsEntries = $entries->get($mwId, collect());
            $filled = $wsEntries->filter(function ($e): bool {
                return trim((string) ($e->purchase_date ?? '')) !== ''
                    || trim((string) ($e->item_name ?? '')) !== ''
                    || trim((string) ($e->quantity_kg ?? '')) !== ''
                    || $e->price !== null;
            });

            $distinctDates = $filled
                ->map(fn ($e) => trim((string) ($e->purchase_date ?? '')))
                ->filter(fn ($d) => $d !== '')
                ->unique()
                ->count();

            $qtySum = 0.0;
            foreach ($filled as $e) {
                $rawQty = trim((string) ($e->quantity_kg ?? ''));
                if ($rawQty === '') {
                    continue;
                }
                $normalized = str_replace(',', '.', preg_replace('/[^0-9,.\-]/', '', $rawQty) ?? '');
                if (is_numeric($normalized)) {
                    $qtySum += max(0.0, (float) $normalized);
                }
            }

            $out[$mwId] = [
                'total_amount' => (float) $filled->sum(fn ($e) => (float) ($e->price ?? 0)),
                'entries_count' => $filled->count(),
                'active_days' => $distinctDates,
                'total_quantity_kg' => round($qtySum, 2),
                'tables_count' => (int) ($tableCounts[$mwId] ?? 0),
            ];
        }

        return $out;
    }

    /**
     * Get Owner-only dedicated Payroll Analytics using SQL aggregations.
     * Supports both full-year view and specific monthly filtering, active and archived years.
     */
    public function getPayrollAnalytics(OperationalYear $year, ?int $monthFilter = null, ?User $viewer = null): array
    {
        if ($viewer !== null) {
            $viewer->refresh();
            abort_unless($viewer->isOwner() && $viewer->isActive(), 403, 'Akses ditolak: Analitik Payroll hanya untuk Owner.');
        }

        $ver = self::getCacheVersion();
        $monthKey = $monthFilter ?? 'all';
        $cacheKey = "company_analytics:payroll:y{$year->id}:m{$monthKey}:v{$ver}";

        if (isset(self::$memo[$cacheKey])) {
            return self::$memo[$cacheKey];
        }

        $result = Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, function () use ($year, $monthFilter) {
            if (!Schema::hasTable('payroll_periods')) {
                return $this->emptyPayrollAnalytics($year, $monthFilter);
            }

            $workspaces = $year->monthlyWorkspaces()->orderBy('month')->get();
            $periods = PayrollPeriod::query()
                ->where('operational_year_id', $year->id)
                ->get()
                ->keyBy('monthly_workspace_id');

            $allPeriodIds = $periods->pluck('id')->values()->all();
            $targetPeriodIds = $allPeriodIds;

            if ($monthFilter !== null) {
                $targetWorkspaceIds = $workspaces->where('month', $monthFilter)->pluck('id')->all();
                $targetPeriodIds = $periods->whereIn('monthly_workspace_id', $targetWorkspaceIds)->pluck('id')->values()->all();
            }

            // 1. Batched per-period SQL aggregations for ALL 12 months (Charts & Monthly Recap)
            $regByPeriod = $this->queryRegularAggregatesByPeriod($allPeriodIds);
            $borByPeriod = $this->queryBoronganAggregatesByPeriod($allPeriodIds);
            $thrByPeriod = $this->queryThrAggregatesByPeriod($allPeriodIds);

            $monthlyTrends = [];
            $employeeTrends = [];
            $monthlyRecap = [];
            $activePeriodsInScope = 0;

            foreach ($workspaces as $mw) {
                $period = $periods->get($mw->id);
                $pid = $period?->id;

                $reg = $pid ? ($regByPeriod[$pid] ?? null) : null;
                $bor = $pid ? ($borByPeriod[$pid] ?? null) : null;
                $thr = $pid ? ($thrByPeriod[$pid] ?? null) : null;

                $regRec = (float) ($reg->regular_recorded ?? 0);
                $regPaid = (float) ($reg->regular_paid ?? 0);
                $borPayable = (float) ($bor->borongan_payable ?? 0);
                $borPaid = (float) ($bor->borongan_paid ?? 0);
                $thrRec = (float) ($thr->thr_recorded ?? 0);
                $thrPaid = (float) ($thr->thr_paid ?? 0);

                $totalCost = $regRec + $borPayable + $thrRec;
                $totalPaid = $regPaid + $borPaid + $thrPaid;
                $unpaidBalance = max(0.0, $totalCost - $totalPaid);

                $regEmployees = (int) ($reg->employee_count ?? 0);
                $borWorkers = (int) ($bor->worker_count ?? 0);
                $thrEmployees = (int) ($thr->thr_count ?? 0);
                $totalEmpInMonth = max($regEmployees, $thrEmployees) + $borWorkers;

                if ($period && ($totalCost > 0 || $regEmployees > 0 || $borWorkers > 0 || $thrEmployees > 0)) {
                    $activePeriodsInScope++;
                }

                $monthlyTrends[] = [
                    'month' => $mw->month,
                    'name' => $mw->name,
                    'regular_recorded' => $regRec,
                    'regular_paid' => $regPaid,
                    'borongan_payable' => $borPayable,
                    'borongan_paid' => $borPaid,
                    'thr_recorded' => $thrRec,
                    'thr_paid' => $thrPaid,
                    'total_cost' => $totalCost,
                    'total_paid' => $totalPaid,
                    'unpaid' => $unpaidBalance,
                    'is_selected_month' => $monthFilter === null || $mw->month === $monthFilter,
                ];

                $employeeTrends[] = [
                    'month' => $mw->month,
                    'name' => $mw->name,
                    'regular_employees' => $regEmployees,
                    'borongan_workers' => $borWorkers,
                    'thr_employees' => $thrEmployees,
                    'total_employees' => $totalEmpInMonth,
                    'is_selected_month' => $monthFilter === null || $mw->month === $monthFilter,
                ];

                if ($monthFilter === null || $mw->month === $monthFilter) {
                    $monthlyRecap[] = [
                        'month' => $mw->month,
                        'name' => $mw->name,
                        'period_id' => $pid,
                        'status' => $period?->status ?? 'uninitialized',
                        'employee_count' => $regEmployees,
                        'borongan_worker_count' => $borWorkers,
                        'regular_recorded' => $regRec,
                        'regular_paid' => $regPaid,
                        'borongan_payable' => $borPayable,
                        'borongan_paid' => $borPaid,
                        'thr_recorded' => $thrRec,
                        'thr_paid' => $thrPaid,
                        'total_cost' => $totalCost,
                        'total_paid' => $totalPaid,
                        'unpaid_balance' => $unpaidBalance,
                        'paid_count' => (int) ($reg->paid_count ?? 0),
                        'pending_count' => (int) ($reg->pending_count ?? 0),
                        'unpaid_count' => (int) ($reg->unpaid_count ?? 0),
                    ];
                }
            }

            // 2. Scope-level SQL KPIs (respects monthFilter if set)
            $scopeReg = $this->queryScopedRegularKpis($targetPeriodIds);
            $scopeBor = $this->queryScopedBoronganKpis($targetPeriodIds);
            $scopeThr = $this->queryScopedThrKpis($targetPeriodIds);

            $regularRecorded = (float) ($scopeReg->regular_recorded ?? 0);
            $regularPaid = (float) ($scopeReg->regular_paid ?? 0);
            $regularPending = (float) ($scopeReg->regular_pending ?? 0);
            $regularUnpaid = (float) ($scopeReg->regular_unpaid ?? 0);

            $boronganPayable = (float) ($scopeBor->borongan_payable ?? 0);
            $boronganPaid = (float) ($scopeBor->borongan_paid ?? 0);
            $boronganUnpaid = max(0.0, $boronganPayable - $boronganPaid);

            $thrRecorded = (float) ($scopeThr->thr_recorded ?? 0);
            $thrPaid = (float) ($scopeThr->thr_paid ?? 0);
            $thrPending = (float) ($scopeThr->thr_pending ?? 0);
            $thrUnpaid = (float) ($scopeThr->thr_unpaid ?? 0);

            $totalPayrollCost = $regularRecorded + $boronganPayable + $thrRecorded;
            $totalPayrollPaid = $regularPaid + $boronganPaid + $thrPaid;
            $totalPayrollUnpaid = max(0.0, $totalPayrollCost - $totalPayrollPaid);
            $paymentCompletionPct = $totalPayrollCost > 0
                ? round(($totalPayrollPaid / $totalPayrollCost) * 100, 1)
                : 0.0;

            // Distinct employee count in scope across regular, borongan, and THR
            $distinctEmployeeCount = $this->queryDistinctEmployeesInScope($targetPeriodIds);
            $activeMasterEmployees = (int) PayrollEmployee::where('is_active', true)->count();

            $totalBaseSalary = (float) ($scopeReg->total_base_salary ?? 0);
            $totalBonuses = (float) ($scopeReg->total_bonus ?? 0);
            $totalDutyBongkar = (float) ($scopeReg->total_duty_bongkar ?? 0);
            $totalDutyMuat = (float) ($scopeReg->total_duty_muat ?? 0);
            $totalDutyLembur = (float) ($scopeReg->total_duty_lembur ?? 0);
            $totalDutyOvertime = (float) ($scopeReg->total_duty_overtime ?? 0);
            $totalDuties = $totalDutyBongkar + $totalDutyMuat + $totalDutyLembur + $totalDutyOvertime;
            $totalStaffAllowance = (float) ($scopeReg->total_staff_allowance ?? 0);
            $totalAttendanceDeductions = (float) ($scopeReg->total_absence_deduction ?? 0);

            $populatedSalaries = (int) ($scopeReg->populated_salary_count ?? 0);
            $averageSalary = $populatedSalaries > 0 ? round($regularRecorded / $populatedSalaries, 2) : 0.0;
            $averageBaseSalary = $populatedSalaries > 0 ? round($totalBaseSalary / $populatedSalaries, 2) : 0.0;

            $stafNetTotal = (float) ($scopeReg->staf_net_total ?? 0);
            $operasionalNetTotal = (float) ($scopeReg->operasional_net_total ?? 0);
            $stafCount = (int) ($scopeReg->staf_count ?? 0);
            $operasionalCount = (int) ($scopeReg->operasional_count ?? 0);

            $grossCompBase = $totalBaseSalary + $totalBonuses + $totalDuties + $boronganPayable + $thrRecorded;
            $costDistribution = [
                ['label' => 'Gaji Pokok', 'amount' => $totalBaseSalary, 'color' => '#142B4A'],
                ['label' => 'Tunjangan Tugas (Bongkar/Muat/Lembur/OT)', 'amount' => $totalDuties, 'color' => '#315E91'],
                ['label' => 'Bonus Karyawan', 'amount' => $totalBonuses, 'color' => '#0EA5E9'],
                ['label' => 'Borongan / Trimming', 'amount' => $boronganPayable, 'color' => '#10B981'],
                ['label' => 'THR', 'amount' => $thrRecorded, 'color' => '#6366F1'],
                ['label' => 'Potongan Absensi (Pengurang)', 'amount' => $totalAttendanceDeductions, 'color' => '#EF4444'],
            ];
            foreach ($costDistribution as &$distItem) {
                $distItem['pct'] = $grossCompBase > 0 ? round(($distItem['amount'] / $grossCompBase) * 100, 1) : 0.0;
            }
            unset($distItem);

            // 3. Employee Payroll Summary table (SQL aggregated per employee within target periods)
            $employeeSummary = $this->queryEmployeeSummaryTable($targetPeriodIds);

            // 4. Payment Status breakdown across Regular, Borongan, and THR
            $paymentStatusSummary = [
                'regular' => [
                    'paid_count' => (int) ($scopeReg->paid_count ?? 0),
                    'pending_count' => (int) ($scopeReg->pending_count ?? 0),
                    'unpaid_count' => (int) ($scopeReg->unpaid_count ?? 0),
                    'paid_amount' => $regularPaid,
                    'pending_amount' => $regularPending,
                    'unpaid_amount' => $regularUnpaid,
                ],
                'borongan' => [
                    'paid_count' => (int) ($scopeBor->paid_count ?? 0),
                    'pending_count' => (int) ($scopeBor->pending_count ?? 0),
                    'unpaid_count' => (int) ($scopeBor->unpaid_count ?? 0),
                    'paid_amount' => $boronganPaid,
                    'unpaid_amount' => $boronganUnpaid,
                ],
                'thr' => [
                    'paid_count' => (int) ($scopeThr->paid_count ?? 0),
                    'pending_count' => (int) ($scopeThr->pending_count ?? 0),
                    'unpaid_count' => (int) ($scopeThr->unpaid_count ?? 0),
                    'paid_amount' => $thrPaid,
                    'pending_amount' => $thrPending,
                    'unpaid_amount' => $thrUnpaid,
                ],
                'totals' => [
                    'paid_count' => (int) ($scopeReg->paid_count ?? 0) + (int) ($scopeBor->paid_count ?? 0) + (int) ($scopeThr->paid_count ?? 0),
                    'pending_count' => (int) ($scopeReg->pending_count ?? 0) + (int) ($scopeBor->pending_count ?? 0) + (int) ($scopeThr->pending_count ?? 0),
                    'unpaid_count' => (int) ($scopeReg->unpaid_count ?? 0) + (int) ($scopeBor->unpaid_count ?? 0) + (int) ($scopeThr->unpaid_count ?? 0),
                    'total_paid' => $totalPayrollPaid,
                    'total_unpaid' => $totalPayrollUnpaid,
                ],
            ];

            return [
                'year' => $year->year,
                'selected_month' => $monthFilter,
                'is_archived' => $year->is_archived,
                'has_data' => ($totalPayrollCost > 0 || $distinctEmployeeCount > 0 || $totalAttendanceDeductions > 0),
                'summary' => [
                    'total_payroll_cost' => $totalPayrollCost,
                    'total_payroll_paid' => $totalPayrollPaid,
                    'total_payroll_unpaid' => $totalPayrollUnpaid,
                    'payment_completion_pct' => $paymentCompletionPct,
                    'regular_recorded' => $regularRecorded,
                    'regular_paid' => $regularPaid,
                    'borongan_payable' => $boronganPayable,
                    'borongan_paid' => $boronganPaid,
                    'employee_count' => $distinctEmployeeCount,
                    'active_master_employees' => $activeMasterEmployees,
                    'active_periods_count' => $activePeriodsInScope,
                    'average_salary' => $averageSalary,
                    'average_base_salary' => $averageBaseSalary,
                    'total_bonuses' => $totalBonuses,
                    'total_duties' => $totalDuties,
                    'total_staff_allowance' => $totalStaffAllowance,
                    'total_attendance_deductions' => $totalAttendanceDeductions,
                    'total_thr' => $thrRecorded,
                    'thr_paid' => $thrPaid,
                    'thr_unpaid' => max(0.0, $thrRecorded - $thrPaid),
                ],
                'charts' => [
                    'monthly_payroll_trends' => $monthlyTrends,
                    'cost_distribution' => $costDistribution,
                    'compensation_composition' => [
                        'by_group' => [
                            ['label' => 'Staf', 'records' => $stafCount, 'amount' => $stafNetTotal],
                            ['label' => 'Operasional', 'records' => $operasionalCount, 'amount' => $operasionalNetTotal],
                        ],
                        'by_component' => [
                            ['label' => 'Gaji Pokok', 'amount' => $totalBaseSalary],
                            ['label' => 'Bonus', 'amount' => $totalBonuses],
                            ['label' => 'Bongkar / Muat / Lembur / OT', 'amount' => $totalDuties],
                            ['label' => 'Borongan Trimming', 'amount' => $boronganPayable],
                            ['label' => 'THR', 'amount' => $thrRecorded],
                        ],
                    ],
                    'employee_count_trends' => $employeeTrends,
                ],
                'tables' => [
                    'employee_summary' => $employeeSummary,
                    'payment_status' => $paymentStatusSummary,
                    'monthly_recap' => $monthlyRecap,
                ],
            ];
        });

        self::$memo[$cacheKey] = $result;
        return $result;
    }

    /**
     * Get multi-year comparative analytics across active and archived operational years,
     * integrating Analisa financial/operational metrics and Payroll expenses/headcount.
     */
    public function getYearlyComparison(?User $viewer = null): array
    {
        $includePayroll = $viewer === null || ($viewer->isOwner() && $viewer->isActive());
        $ver = self::getCacheVersion();
        $cacheKey = "company_analytics:comparison:p" . ($includePayroll ? '1' : '0') . ":v{$ver}";

        if (isset(self::$memo[$cacheKey])) {
            return self::$memo[$cacheKey];
        }

        $allYears = OperationalYear::with(['monthlyWorkspaces.group.sheets'])
            ->orderBy('year', 'asc')
            ->get();

        $result = Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, function () use ($allYears, $includePayroll) {
            $comparison = [];
            foreach ($allYears as $year) {
                $metrics = $this->calculateYearMetrics($year);
                $payrollOverview = $metrics['payroll_overview'];

                $comparison[] = [
                    'year_id' => $year->id,
                    'year' => $year->year,
                    'is_archived' => $year->is_archived,
                    'status' => $year->status,
                    'workspaces_count' => $year->monthlyWorkspaces->count(),
                    'financial' => $metrics['financial_summary'],
                    'operational' => $metrics['operational_summary'],
                    'payroll' => $includePayroll ? [
                        'total_payroll_expense' => $metrics['financial_summary']['total_payroll'],
                        'total_payroll_paid' => $metrics['financial_summary']['total_payroll_paid'],
                        'total_payroll_unpaid' => $metrics['financial_summary']['total_payroll_unpaid'],
                        'regular_payroll_total' => $payrollOverview['regular_payroll_total'],
                        'borongan_total' => $payrollOverview['borongan_total'],
                        'thr_total' => $payrollOverview['thr_total'],
                        'thr_paid' => $payrollOverview['thr_paid'],
                        'employee_count' => $payrollOverview['employee_count'],
                        'average_compensation' => $payrollOverview['average_compensation'],
                        'total_bonuses' => $payrollOverview['total_bonuses'],
                        'total_deductions' => $payrollOverview['total_deductions'],
                        'payment_completion_pct' => $payrollOverview['payment_completion_pct'],
                    ] : null,
                    'meal_allowance' => $metrics['meal_allowance_overview'],
                ];
            }

            return [
                'all_years' => $allYears,
                'comparison' => $comparison,
            ];
        });

        // Keep Eloquent Collection fresh even on serialized cache hits
        $result['all_years'] = $allYears;
        self::$memo[$cacheKey] = $result;
        return $result;
    }

    /**
     * Compute aggregated financial, operational, and Payroll metrics for an operational year.
     * Supports optional month filtering (1..12) and uses batched queries + cache to avoid N+1.
     */
    public function calculateYearMetrics(OperationalYear $year, ?int $monthFilter = null): array
    {
        $ver = self::getCacheVersion();
        $monthKey = $monthFilter ?? 'all';
        $cacheKey = "company_analytics:year:y{$year->id}:m{$monthKey}:v{$ver}";

        if (isset(self::$memo[$cacheKey])) {
            return self::$memo[$cacheKey];
        }

        $result = Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, function () use ($year, $monthFilter) {
            $workspaces = $year->monthlyWorkspaces()
                ->with(['group.sheets'])
                ->when($monthFilter !== null, fn ($q) => $q->where('month', $monthFilter))
                ->orderBy('month')
                ->get();

            // Pre-collect sheet IDs by type for batched cell retrieval (Zero N+1)
            $rankSheetIds = [];
            $analisaSheetIds = [];
            $costSheetIds = [];
            $workspaceSheetMap = [];

            foreach ($workspaces as $mw) {
                $group = $mw->group;
                if (!$group) {
                    continue;
                }
                $sheets = $group->sheets;
                $rankSheet = $sheets->firstWhere('name', 'Rank') ?? $sheets->firstWhere(fn ($s) => strtolower($s->name) === 'rank');
                $analisaSheet = $sheets->firstWhere('name', 'Analisa') ?? $sheets->firstWhere(fn ($s) => strtolower($s->name) === 'analisa');
                $costSheet = $sheets->firstWhere('name', 'Cost') ?? $sheets->firstWhere(fn ($s) => strtolower($s->name) === 'cost');

                if ($rankSheet) {
                    $rankSheetIds[] = $rankSheet->id;
                }
                if ($analisaSheet) {
                    $analisaSheetIds[] = $analisaSheet->id;
                }
                if ($costSheet) {
                    $costSheetIds[] = $costSheet->id;
                }

                $workspaceSheetMap[$mw->id] = [
                    'rank_id' => $rankSheet?->id,
                    'analisa_id' => $analisaSheet?->id,
                    'cost_id' => $costSheet?->id,
                ];
            }

            $rankBatch = $this->extractRankSheetsBatched($rankSheetIds);
            $analisaBatch = $this->extractAnalisaSheetsBatched($analisaSheetIds);
            $costBatch = $this->extractCostSheetsBatched($costSheetIds);

            // Pre-fetch Payroll & Meal Allowance aggregates per monthly_workspace_id (SQL aggregation)
            $workspaceIds = $workspaces->pluck('id')->all();
            $payrollByWorkspace = $this->loadPayrollByWorkspaceForYear($year->id, $workspaceIds);
            $mealByWorkspace = $this->loadMealAllowanceByWorkspaceForYear($workspaceIds);

            $totalOmset = 0.0;
            $totalRM = 0.0;
            $totalMargin = 0.0;
            $totalCost = 0.0;
            $totalPayroll = 0.0;
            $totalPayrollPaid = 0.0;
            $totalPayrollUnpaid = 0.0;
            $totalRegularPayroll = 0.0;
            $totalBorongan = 0.0;
            $totalThr = 0.0;
            $totalThrPaid = 0.0;
            $totalBonuses = 0.0;
            $totalDeductions = 0.0;
            $totalMealAllowance = 0.0;
            $mealEntriesCount = 0;
            $mealActiveDaysCount = 0;
            $mealTotalQuantityKg = 0.0;
            $mealTablesCount = 0;
            $mealActiveMonths = [];
            $totalNett = 0.0;
            $totalNettCash = 0.0;
            $totalBank = 0.0;

            $totalRawMaterialKg = 0.0;
            $totalFilletKg = 0.0;
            $totalFinishedGoodsKg = 0.0;
            $totalSideProductKg = 0.0;

            $costMC = 0.0;
            $costPB = 0.0;
            $costChemicals = 0.0;
            $costListrik = 0.0;
            $costAir = 0.0;
            $costEs = 0.0;
            $costSolar = 0.0;
            $costTransport = 0.0;
            $costColdStorage = 0.0;
            $costSewa = 0.0;

            $paidRecordsCount = 0;
            $pendingRecordsCount = 0;
            $unpaidRecordsCount = 0;
            $payrollModuleMonths = 0;
            $legacyRankMonths = 0;
            $monthlyBreakdown = [];
            $hasAnyData = false;
            $activePeriodIds = [];

            foreach ($workspaces as $mw) {
                $group = $mw->group;
                if (!$group) {
                    continue;
                }

                $map = $workspaceSheetMap[$mw->id] ?? [];
                $rankData = ($map['rank_id'] ?? null) ? ($rankBatch[$map['rank_id']] ?? []) : [];

                $mOmset = $rankData['omset'] ?? 0.0;
                $mRM = $rankData['rm'] ?? 0.0;
                $mMargin = $rankData['margin'] ?? 0.0;
                $mCost = $rankData['cost'] ?? 0.0;
                $mBank = $rankData['bank_total'] ?? 0.0;

                // Authoritative Payroll recognition & double-counting prevention:
                $pw = $payrollByWorkspace[$mw->id] ?? null;
                $hasPayrollDbFinancial = $pw !== null && (
                    $pw['regular_recorded'] > 0
                    || $pw['borongan_payable'] > 0
                    || $pw['borongan_paid'] > 0
                    || $pw['thr_recorded'] > 0
                );

                if ($hasPayrollDbFinancial) {
                    // Use Payroll Module DB as single source of truth; Rank!C6 is NOT added (prevents double-counting).
                    $mPayroll = $pw['total_recorded'];
                    $mPayrollPaid = $pw['total_paid'];
                    $mPayrollUnpaid = max(0.0, $mPayroll - $mPayrollPaid);
                    $mPayrollSource = 'payroll_module';
                    $payrollModuleMonths++;
                } else {
                    // Legacy fallback to Rank Row 6 only when Payroll module has no recorded figures,
                    // while ignoring stale template external-link defaults (e.g. =[1]Payroll!$L$38 on blank sheets).
                    $rankPayroll = $rankData['payroll'] ?? 0.0;
                    $isStaleExternalTemplate = ($rankData['payroll_is_external'] ?? false)
                        && $mOmset <= 0.0 && $mRM <= 0.0 && $mCost <= 0.0;

                    if ($isStaleExternalTemplate) {
                        $rankPayroll = 0.0;
                    }

                    $mPayroll = $rankPayroll;
                    // Never assume unverified legacy Rank payroll has already been paid unless confirmed in Payroll DB
                    $mPayrollPaid = 0.0;
                    $mPayrollUnpaid = $mPayroll;
                    $mPayrollSource = $mPayroll > 0 ? 'analisa_rank_legacy' : 'none';
                    if ($mPayroll > 0) {
                        $legacyRankMonths++;
                    }
                }

                if ($pw !== null) {
                    $paidRecordsCount += $pw['paid_count'];
                    $pendingRecordsCount += $pw['pending_count'];
                    $unpaidRecordsCount += $pw['unpaid_count'];
                    $totalRegularPayroll += $pw['regular_recorded'];
                    $totalBorongan += $pw['borongan_payable'];
                    $totalThr += $pw['thr_recorded'];
                    $totalThrPaid += $pw['thr_paid'];
                    $totalBonuses += $pw['total_bonuses'];
                    $totalDeductions += $pw['total_deductions'];
                    if ($pw['period_id']) {
                        $activePeriodIds[] = $pw['period_id'];
                    }
                }

                // Authoritative Meal Allowance recognition (separate table, zero overlap with Analisa Cost or Payroll)
                $mealRow = $mealByWorkspace[$mw->id] ?? null;
                $mMealAllowance = $mealRow['total_amount'] ?? 0.0;
                $mMealEntries = $mealRow['entries_count'] ?? 0;
                $mMealDays = $mealRow['active_days'] ?? 0;
                $mMealQtyKg = $mealRow['total_quantity_kg'] ?? 0.0;
                $mMealTables = $mealRow['tables_count'] ?? 0;

                if ($mMealAllowance > 0 || $mMealEntries > 0) {
                    $hasAnyData = true;
                    $mealActiveMonths[] = [
                        'month' => $mw->month,
                        'name' => $mw->name,
                        'total' => $mMealAllowance,
                        'entries_count' => $mMealEntries,
                        'active_days' => $mMealDays,
                    ];
                }

                $totalMealAllowance += $mMealAllowance;
                $mealEntriesCount += $mMealEntries;
                $mealActiveDaysCount += $mMealDays;
                $mealTotalQuantityKg += $mMealQtyKg;
                $mealTablesCount += $mMealTables;

                // Consolidated Net Profit = Gross Margin - Operational Costs (Analisa) - Recorded Payroll - Meal Allowance
                $mNett = ($mMargin > 0 || $mCost > 0 || $mPayroll > 0 || $mMealAllowance > 0)
                    ? ($mMargin - $mCost - $mPayroll - $mMealAllowance)
                    : 0.0;
                $mNettCash = ($mMargin > 0 || $mCost > 0 || $mPayrollPaid > 0 || $mMealAllowance > 0)
                    ? ($mMargin - $mCost - $mPayrollPaid - $mMealAllowance)
                    : 0.0;

                if ($mOmset > 0 || $mRM > 0 || $mCost > 0 || $mPayroll > 0 || $mMealAllowance > 0) {
                    $hasAnyData = true;
                }

                $totalOmset += $mOmset;
                $totalRM += $mRM;
                $totalMargin += $mMargin;
                $totalCost += $mCost;
                $totalPayroll += $mPayroll;
                $totalPayrollPaid += $mPayrollPaid;
                $totalPayrollUnpaid += $mPayrollUnpaid;
                $totalNett += $mNett;
                $totalNettCash += $mNettCash;
                $totalBank += $mBank;

                // 2. Operational metrics from Analisa (unchanged formulas)
                $analisaData = ($map['analisa_id'] ?? null) ? ($analisaBatch[$map['analisa_id']] ?? []) : [];
                $mRMKg = $analisaData['rm_kg'] ?? 0.0;
                $mFilletKg = $analisaData['fillet_kg'] ?? 0.0;
                $mFinishedGoodsKg = $analisaData['finished_goods_kg'] ?? 0.0;
                $mSideProductKg = $analisaData['side_product_kg'] ?? 0.0;

                if ($mRMKg > 0 || $mFilletKg > 0 || $mFinishedGoodsKg > 0) {
                    $hasAnyData = true;
                }

                $totalRawMaterialKg += $mRMKg;
                $totalFilletKg += $mFilletKg;
                $totalFinishedGoodsKg += $mFinishedGoodsKg;
                $totalSideProductKg += $mSideProductKg;

                // 3. Cost Sheet itemized utilities & supplies (unchanged formulas)
                $costData = ($map['cost_id'] ?? null) ? ($costBatch[$map['cost_id']] ?? []) : [];
                $costMC += $costData['mc'] ?? 0.0;
                $costPB += $costData['pb'] ?? 0.0;
                $costChemicals += $costData['chemicals'] ?? 0.0;
                $costListrik += $costData['listrik'] ?? 0.0;
                $costAir += $costData['air'] ?? 0.0;
                $costEs += $costData['es'] ?? 0.0;
                $costSolar += $costData['solar'] ?? 0.0;
                $costTransport += $costData['transport'] ?? 0.0;
                $costColdStorage += $costData['cold_storage'] ?? 0.0;
                $costSewa += $costData['sewa'] ?? 0.0;

                $monthlyBreakdown[] = [
                    'workspace_id' => $mw->id,
                    'group_id' => $group->id,
                    'month' => $mw->month,
                    'name' => $mw->name,
                    'has_data' => ($mOmset > 0 || $mRM > 0 || $mCost > 0 || $mPayroll > 0 || $mMealAllowance > 0 || $mRMKg > 0),
                    'financial' => [
                        'omset' => $mOmset,
                        'rm' => $mRM,
                        'margin' => $mMargin,
                        'cost' => $mCost,
                        'payroll' => $mPayroll,
                        'payroll_paid' => $mPayrollPaid,
                        'payroll_unpaid' => $mPayrollUnpaid,
                        'regular_payroll' => $pw['regular_recorded'] ?? 0.0,
                        'borongan' => $pw['borongan_payable'] ?? 0.0,
                        'thr' => $pw['thr_recorded'] ?? 0.0,
                        'payroll_source' => $mPayrollSource,
                        'meal_allowance' => $mMealAllowance,
                        'nett' => $mNett,
                        'nett_cash' => $mNettCash,
                        'bank' => $mBank,
                    ],
                    'operational' => [
                        'rm_kg' => $mRMKg,
                        'fillet_kg' => $mFilletKg,
                        'finished_goods_kg' => $mFinishedGoodsKg,
                        'rendemen_fillet_pct' => $mRMKg > 0 ? round(($mFilletKg / $mRMKg) * 100, 2) : 0.0,
                    ],
                    'payroll_meta' => [
                        'employee_count' => $pw['employee_count'] ?? 0,
                        'paid_count' => $pw['paid_count'] ?? 0,
                        'pending_count' => $pw['pending_count'] ?? 0,
                        'unpaid_count' => $pw['unpaid_count'] ?? 0,
                        'status' => $pw['period_status'] ?? null,
                    ],
                ];
            }

            $marginPct = $totalOmset > 0 ? round(($totalMargin / $totalOmset) * 100, 2) : 0.0;
            $netProfitMarginPct = $totalOmset > 0 ? round(($totalNett / $totalOmset) * 100, 2) : 0.0;
            $rendemenFilletPct = $totalRawMaterialKg > 0 ? round(($totalFilletKg / $totalRawMaterialKg) * 100, 2) : 0.0;
            $totalRendemenPct = $totalRawMaterialKg > 0 ? round((($totalFinishedGoodsKg + $totalSideProductKg) / $totalRawMaterialKg) * 100, 2) : 0.0;

            $distinctEmployees = $this->queryDistinctEmployeesInScope($activePeriodIds);
            $activeMasterEmployees = Schema::hasTable('payroll_employees')
                ? (int) PayrollEmployee::where('is_active', true)->count()
                : 0;
            $paymentCompletionPct = $totalPayroll > 0 ? round(($totalPayrollPaid / $totalPayroll) * 100, 1) : 0.0;
            $averageCompensation = $distinctEmployees > 0 ? round($totalPayroll / $distinctEmployees, 2) : 0.0;

            $mealActiveMonthsCollection = collect($mealActiveMonths);
            $mealActiveCount = $mealActiveMonthsCollection->count();
            $mealHighestMonth = $mealActiveMonthsCollection->sortByDesc('total')->first();
            $mealLowestMonth = $mealActiveMonthsCollection->sortBy('total')->first();
            $mealAvgPerActiveMonth = $mealActiveCount > 0 ? round($totalMealAllowance / $mealActiveCount, 2) : 0.0;
            $mealAvgPerMonth = $monthFilter !== null
                ? $totalMealAllowance
                : ($mealActiveCount > 0 ? $mealAvgPerActiveMonth : 0.0);

            return [
                'has_data' => $hasAnyData,
                'financial_summary' => [
                    'total_omset' => $totalOmset,
                    'total_rm' => $totalRM,
                    'total_margin' => $totalMargin,
                    'margin_pct' => $marginPct,
                    'total_cost' => $totalCost,
                    'total_payroll' => $totalPayroll,
                    'total_payroll_paid' => $totalPayrollPaid,
                    'total_payroll_unpaid' => $totalPayrollUnpaid,
                    'total_regular_payroll' => $totalRegularPayroll,
                    'total_borongan' => $totalBorongan,
                    'total_thr' => $totalThr,
                    'total_thr_paid' => $totalThrPaid,
                    'total_meal_allowance' => $totalMealAllowance,
                    'total_nett' => $totalNett,
                    'total_nett_cash' => $totalNettCash,
                    'net_profit_margin_pct' => $netProfitMarginPct,
                    'total_bank' => $totalBank,
                ],
                'operational_summary' => [
                    'total_rm_kg' => $totalRawMaterialKg,
                    'total_fillet_kg' => $totalFilletKg,
                    'rendemen_fillet_pct' => $rendemenFilletPct,
                    'total_finished_goods_kg' => $totalFinishedGoodsKg,
                    'total_side_product_kg' => $totalSideProductKg,
                    'total_rendemen_pct' => $totalRendemenPct,
                ],
                'payroll_overview' => [
                    'total_payroll_cost' => $totalPayroll,
                    'total_payroll_paid' => $totalPayrollPaid,
                    'total_payroll_unpaid' => $totalPayrollUnpaid,
                    'regular_payroll_total' => $totalRegularPayroll,
                    'borongan_total' => $totalBorongan,
                    'thr_total' => $totalThr,
                    'thr_paid' => $totalThrPaid,
                    'total_bonuses' => $totalBonuses,
                    'total_deductions' => $totalDeductions,
                    'employee_count' => $distinctEmployees,
                    'active_master_employees' => $activeMasterEmployees,
                    'average_compensation' => $averageCompensation,
                    'paid_records_count' => $paidRecordsCount,
                    'pending_records_count' => $pendingRecordsCount,
                    'unpaid_records_count' => $unpaidRecordsCount,
                    'payment_completion_pct' => $paymentCompletionPct,
                ],
                'meal_allowance_overview' => [
                    'total_amount' => $totalMealAllowance,
                    'average_per_month' => $mealAvgPerMonth,
                    'average_per_active_month' => $mealAvgPerActiveMonth,
                    'active_months_count' => $mealActiveCount,
                    'total_entries_count' => $mealEntriesCount,
                    'total_active_days' => $mealActiveDaysCount,
                    'total_quantity_kg' => round($mealTotalQuantityKg, 2),
                    'tables_count' => $mealTablesCount,
                    'highest_month' => $mealHighestMonth,
                    'lowest_month' => $mealLowestMonth,
                    'has_data' => ($totalMealAllowance > 0 || $mealEntriesCount > 0),
                ],
                'recognition_audit' => [
                    'analisa_cost_excludes_salaries' => true,
                    'double_counting_prevented' => true,
                    'payroll_module_months' => $payrollModuleMonths,
                    'legacy_rank_months' => $legacyRankMonths,
                    'recognition_rule' => 'Accrual: Gross Margin - Analisa Operational Cost - Recorded Payroll - Uang Makan. Each cost module is summed independently without overlap.',
                ],
                'cost_composition' => [
                    'raw_materials' => $totalRM,
                    'operational_cost' => $totalCost,
                    'payroll' => $totalPayroll,
                    'payroll_paid' => $totalPayrollPaid,
                    'payroll_unpaid' => $totalPayrollUnpaid,
                    'meal_allowance' => $totalMealAllowance,
                    'total' => $totalRM + $totalCost + $totalPayroll + $totalMealAllowance,
                ],
                'utilities_and_supplies' => [
                    'packaging_mc' => $costMC,
                    'packaging_pb' => $costPB,
                    'chemicals' => $costChemicals,
                    'listrik' => $costListrik,
                    'air' => $costAir,
                    'es' => $costEs,
                    'solar' => $costSolar,
                    'transport' => $costTransport,
                    'cold_storage' => $costColdStorage,
                    'sewa' => $costSewa,
                ],
                'monthly_breakdown' => $monthlyBreakdown,
            ];
        });

        self::$memo[$cacheKey] = $result;
        return $result;
    }

    /**
     * Batched Rank sheet extraction (column C, rows 2,3,4,5,6,7,10,11,13) eliminating N+1 queries.
     *
     * @param array<int, int> $sheetIds
     * @return array<int, array<string, mixed>>
     */
    private function extractRankSheetsBatched(array $sheetIds): array
    {
        if ($sheetIds === []) {
            return [];
        }

        $cols = SpreadsheetColumn::whereIn('sheet_id', $sheetIds)
            ->where('letter', 'C')
            ->pluck('id', 'sheet_id');

        if ($cols->isEmpty()) {
            return [];
        }

        $rows = SpreadsheetRow::whereIn('sheet_id', $sheetIds)
            ->whereIn('sort_order', [2, 3, 4, 5, 6, 7, 10, 11, 13])
            ->get(['id', 'sheet_id', 'sort_order']);

        if ($rows->isEmpty()) {
            return [];
        }

        $cellsByRow = SpreadsheetCell::whereIn('row_id', $rows->pluck('id'))
            ->whereIn('column_id', $cols->values())
            ->get(['row_id', 'column_id', 'value', 'formula'])
            ->keyBy('row_id');

        $rowsBySheet = $rows->groupBy('sheet_id');
        $out = [];

        foreach ($sheetIds as $sid) {
            $colId = $cols[$sid] ?? null;
            if (!$colId) {
                continue;
            }
            $sheetRows = ($rowsBySheet[$sid] ?? collect())->keyBy('sort_order');

            $getCell = function (int $sortOrder) use ($sheetRows, $cellsByRow, $colId): ?SpreadsheetCell {
                $row = $sheetRows->get($sortOrder);
                if (!$row) {
                    return null;
                }
                $cell = $cellsByRow->get($row->id);
                if (!$cell || (int) $cell->column_id !== (int) $colId) {
                    return null;
                }
                return $cell;
            };

            $getVal = function (int $sortOrder) use ($getCell): float {
                $cell = $getCell($sortOrder);
                if (!$cell || $cell->value === null || $cell->value === '') {
                    return 0.0;
                }
                return (float) preg_replace('/[^0-9.\-]/', '', (string) $cell->value);
            };

            $payrollCell = $getCell(6);
            $payrollFormula = (string) ($payrollCell?->formula ?? '');

            $out[$sid] = [
                'omset' => $getVal(2),
                'rm' => $getVal(3),
                'margin' => $getVal(4),
                'cost' => $getVal(5),
                'payroll' => $getVal(6),
                'payroll_is_external' => $payrollFormula !== '' && str_contains($payrollFormula, '['),
                'nett' => $getVal(7),
                'bri' => $getVal(10),
                'bni' => $getVal(11),
                'bank_total' => $getVal(13),
            ];
        }

        return $out;
    }

    /**
     * Batched Analisa sheet extraction (rows 4, 5, 17, 23). Preserves exact operational logic.
     *
     * @param array<int, int> $sheetIds
     * @return array<int, array<string, float>>
     */
    private function extractAnalisaSheetsBatched(array $sheetIds): array
    {
        if ($sheetIds === []) {
            return [];
        }

        $rows = SpreadsheetRow::whereIn('sheet_id', $sheetIds)
            ->whereIn('sort_order', [4, 5, 17, 23])
            ->get(['id', 'sheet_id', 'sort_order']);

        if ($rows->isEmpty()) {
            return [];
        }

        $cellsByRow = SpreadsheetCell::whereIn('row_id', $rows->pluck('id'))
            ->whereNotNull('value')
            ->where('value', '!=', '')
            ->get(['row_id', 'value'])
            ->groupBy('row_id');

        $rowsBySheet = $rows->groupBy('sheet_id');
        $out = [];

        foreach ($sheetIds as $sid) {
            $sheetRows = ($rowsBySheet[$sid] ?? collect())->keyBy('sort_order');
            $sumRow = function (int $sortOrder) use ($sheetRows, $cellsByRow): float {
                $row = $sheetRows->get($sortOrder);
                if (!$row) {
                    return 0.0;
                }
                $sum = 0.0;
                foreach ($cellsByRow->get($row->id, collect()) as $c) {
                    $val = preg_replace('/[^0-9.\-]/', '', (string) $c->value);
                    if (is_numeric($val) && (float) $val > 0) {
                        $sum += (float) $val;
                    }
                }
                return $sum;
            };

            $out[$sid] = [
                'rm_kg' => $sumRow(4),
                'fillet_kg' => $sumRow(5),
                'finished_goods_kg' => $sumRow(17),
                'side_product_kg' => $sumRow(23),
            ];
        }

        return $out;
    }

    /**
     * Batched Cost sheet extraction (rows 8,9,11..19). Preserves exact operational logic.
     *
     * @param array<int, int> $sheetIds
     * @return array<int, array<string, float>>
     */
    private function extractCostSheetsBatched(array $sheetIds): array
    {
        if ($sheetIds === []) {
            return [];
        }

        $rows = SpreadsheetRow::whereIn('sheet_id', $sheetIds)
            ->whereIn('sort_order', [8, 9, 11, 12, 13, 14, 15, 16, 17, 18, 19])
            ->get(['id', 'sheet_id', 'sort_order']);

        if ($rows->isEmpty()) {
            return [];
        }

        $cellsByRow = SpreadsheetCell::whereIn('row_id', $rows->pluck('id'))
            ->whereNotNull('value')
            ->where('value', '!=', '')
            ->get(['row_id', 'value'])
            ->groupBy('row_id');

        $rowsBySheet = $rows->groupBy('sheet_id');
        $out = [];

        foreach ($sheetIds as $sid) {
            $sheetRows = ($rowsBySheet[$sid] ?? collect())->keyBy('sort_order');
            $sumRow = function (int $sortOrder) use ($sheetRows, $cellsByRow): float {
                $row = $sheetRows->get($sortOrder);
                if (!$row) {
                    return 0.0;
                }
                $sum = 0.0;
                foreach ($cellsByRow->get($row->id, collect()) as $c) {
                    $val = preg_replace('/[^0-9.\-]/', '', (string) $c->value);
                    if (is_numeric($val) && (float) $val > 0) {
                        $sum += (float) $val;
                    }
                }
                return $sum;
            };

            $out[$sid] = [
                'mc' => $sumRow(8),
                'pb' => $sumRow(9),
                'chemicals' => $sumRow(11) + $sumRow(12),
                'listrik' => $sumRow(13),
                'air' => $sumRow(14),
                'es' => $sumRow(15),
                'solar' => $sumRow(16),
                'transport' => $sumRow(17),
                'cold_storage' => $sumRow(18),
                'sewa' => $sumRow(19),
            ];
        }

        return $out;
    }

    /**
     * Load SQL-aggregated Payroll expenses & payment status keyed by monthly_workspace_id.
     *
     * @param array<int, int> $workspaceIds
     * @return array<int, array<string, mixed>>
     */
    private function loadPayrollByWorkspaceForYear(int $yearId, array $workspaceIds): array
    {
        if ($workspaceIds === [] || !Schema::hasTable('payroll_periods')) {
            return [];
        }

        $periods = PayrollPeriod::query()
            ->where('operational_year_id', $yearId)
            ->whereIn('monthly_workspace_id', $workspaceIds)
            ->get(['id', 'monthly_workspace_id', 'status']);

        if ($periods->isEmpty()) {
            return [];
        }

        $periodIds = $periods->pluck('id')->all();
        $regAgg = $this->queryRegularAggregatesByPeriod($periodIds);
        $borAgg = $this->queryBoronganAggregatesByPeriod($periodIds);
        $thrAgg = $this->queryThrAggregatesByPeriod($periodIds);

        $map = [];
        foreach ($periods as $p) {
            $reg = $regAgg[$p->id] ?? null;
            $bor = $borAgg[$p->id] ?? null;
            $thr = $thrAgg[$p->id] ?? null;

            $regRecorded = (float) ($reg->regular_recorded ?? 0);
            $regPaid = (float) ($reg->regular_paid ?? 0);
            $borPayable = (float) ($bor->borongan_payable ?? 0);
            $borPaid = (float) ($bor->borongan_paid ?? 0);
            $thrRecorded = (float) ($thr->thr_recorded ?? 0);
            $thrPaid = (float) ($thr->thr_paid ?? 0);

            $map[$p->monthly_workspace_id] = [
                'period_id' => $p->id,
                'period_status' => $p->status,
                'regular_recorded' => $regRecorded,
                'regular_paid' => $regPaid,
                'borongan_payable' => $borPayable,
                'borongan_paid' => $borPaid,
                'thr_recorded' => $thrRecorded,
                'thr_paid' => $thrPaid,
                'total_recorded' => $regRecorded + $borPayable + $thrRecorded,
                'total_paid' => $regPaid + $borPaid + $thrPaid,
                'total_bonuses' => (float) ($reg->total_bonus ?? 0),
                'total_deductions' => (float) ($reg->total_deduction ?? 0),
                'employee_count' => max((int) ($reg->employee_count ?? 0), (int) ($thr->thr_count ?? 0)) + (int) ($bor->worker_count ?? 0),
                'paid_count' => (int) ($reg->paid_count ?? 0) + (int) ($bor->paid_count ?? 0) + (int) ($thr->paid_count ?? 0),
                'pending_count' => (int) ($reg->pending_count ?? 0) + (int) ($bor->pending_count ?? 0) + (int) ($thr->pending_count ?? 0),
                'unpaid_count' => (int) ($reg->unpaid_count ?? 0) + (int) ($bor->unpaid_count ?? 0) + (int) ($thr->unpaid_count ?? 0),
            ];
        }

        return $map;
    }

    /**
     * SQL aggregate per period for payroll_records.
     *
     * @param array<int, int> $periodIds
     */
    private function queryRegularAggregatesByPeriod(array $periodIds): Collection
    {
        if ($periodIds === [] || !Schema::hasTable('payroll_records')) {
            return collect();
        }

        return DB::table('payroll_records')
            ->whereIn('payroll_period_id', $periodIds)
            ->groupBy('payroll_period_id')
            ->selectRaw('
                payroll_period_id,
                COUNT(*) as employee_count,
                COALESCE(SUM(net_salary), 0) as regular_recorded,
                COALESCE(SUM(CASE WHEN payment_status = ? THEN COALESCE(net_salary, 0) ELSE 0 END), 0) as regular_paid,
                COALESCE(SUM(bonus), 0) as total_bonus,
                COALESCE(SUM(absence_deduction), 0) as total_deduction,
                SUM(CASE WHEN payment_status = ? THEN 1 ELSE 0 END) as paid_count,
                SUM(CASE WHEN payment_status = ? THEN 1 ELSE 0 END) as pending_count,
                SUM(CASE WHEN payment_status = ? THEN 1 ELSE 0 END) as unpaid_count
            ', [
                PayrollRecord::PAYMENT_PAID,
                PayrollRecord::PAYMENT_PAID,
                PayrollRecord::PAYMENT_PENDING,
                PayrollRecord::PAYMENT_UNPAID,
            ])
            ->get()
            ->keyBy('payroll_period_id');
    }

    /**
     * SQL aggregate per period for payroll_borongan_summaries.
     *
     * @param array<int, int> $periodIds
     */
    private function queryBoronganAggregatesByPeriod(array $periodIds): Collection
    {
        if ($periodIds === [] || !Schema::hasTable('payroll_borongan_summaries')) {
            return collect();
        }

        return DB::table('payroll_borongan_summaries')
            ->whereIn('payroll_period_id', $periodIds)
            ->groupBy('payroll_period_id')
            ->selectRaw('
                payroll_period_id,
                COUNT(*) as worker_count,
                COALESCE(SUM(COALESCE(total_payable_wage, COALESCE(total_gross_wage, 0) + COALESCE(pending_wage, 0))), 0) as borongan_payable,
                COALESCE(SUM(paid_wage), 0) as borongan_paid,
                SUM(CASE WHEN payment_status = ? THEN 1 ELSE 0 END) as paid_count,
                SUM(CASE WHEN payment_status = ? THEN 1 ELSE 0 END) as pending_count,
                SUM(CASE WHEN payment_status = ? THEN 1 ELSE 0 END) as unpaid_count
            ', [
                PayrollRecord::PAYMENT_PAID,
                PayrollRecord::PAYMENT_PENDING,
                PayrollRecord::PAYMENT_UNPAID,
            ])
            ->get()
            ->keyBy('payroll_period_id');
    }

    /**
     * SQL aggregate per period for payroll_thr_records.
     *
     * @param array<int, int> $periodIds
     */
    private function queryThrAggregatesByPeriod(array $periodIds): Collection
    {
        if ($periodIds === [] || !Schema::hasTable('payroll_thr_records')) {
            return collect();
        }

        return DB::table('payroll_thr_records')
            ->whereIn('payroll_period_id', $periodIds)
            ->groupBy('payroll_period_id')
            ->selectRaw('
                payroll_period_id,
                COUNT(*) as thr_count,
                COALESCE(SUM(thr_amount), 0) as thr_recorded,
                COALESCE(SUM(CASE WHEN payment_status = ? THEN COALESCE(thr_amount, 0) ELSE 0 END), 0) as thr_paid,
                SUM(CASE WHEN payment_status = ? THEN 1 ELSE 0 END) as paid_count,
                SUM(CASE WHEN payment_status = ? THEN 1 ELSE 0 END) as pending_count,
                SUM(CASE WHEN payment_status = ? THEN 1 ELSE 0 END) as unpaid_count
            ', [
                PayrollRecord::PAYMENT_PAID,
                PayrollRecord::PAYMENT_PAID,
                PayrollRecord::PAYMENT_PENDING,
                PayrollRecord::PAYMENT_UNPAID,
            ])
            ->get()
            ->keyBy('payroll_period_id');
    }

    /**
     * Scoped SQL KPIs across target periods for Payroll Analytics tab.
     *
     * @param array<int, int> $periodIds
     */
    private function queryScopedRegularKpis(array $periodIds): ?object
    {
        if ($periodIds === [] || !Schema::hasTable('payroll_records')) {
            return null;
        }

        return DB::table('payroll_records')
            ->whereIn('payroll_period_id', $periodIds)
            ->selectRaw('
                COUNT(*) as record_count,
                SUM(CASE WHEN net_salary IS NOT NULL THEN 1 ELSE 0 END) as populated_salary_count,
                COALESCE(SUM(base_salary), 0) as total_base_salary,
                COALESCE(SUM(bonus), 0) as total_bonus,
                COALESCE(SUM(duty_bongkar), 0) as total_duty_bongkar,
                COALESCE(SUM(duty_muat), 0) as total_duty_muat,
                COALESCE(SUM(duty_lembur), 0) as total_duty_lembur,
                COALESCE(SUM(duty_overtime), 0) as total_duty_overtime,
                COALESCE(SUM(CASE WHEN employee_group = ? THEN COALESCE(staff_allowance, 0) ELSE 0 END), 0) as total_staff_allowance,
                COALESCE(SUM(absence_deduction), 0) as total_absence_deduction,
                COALESCE(SUM(net_salary), 0) as regular_recorded,
                COALESCE(SUM(CASE WHEN payment_status = ? THEN COALESCE(net_salary, 0) ELSE 0 END), 0) as regular_paid,
                COALESCE(SUM(CASE WHEN payment_status = ? THEN COALESCE(net_salary, 0) ELSE 0 END), 0) as regular_pending,
                COALESCE(SUM(CASE WHEN payment_status = ? THEN COALESCE(net_salary, 0) ELSE 0 END), 0) as regular_unpaid,
                SUM(CASE WHEN payment_status = ? THEN 1 ELSE 0 END) as paid_count,
                SUM(CASE WHEN payment_status = ? THEN 1 ELSE 0 END) as pending_count,
                SUM(CASE WHEN payment_status = ? THEN 1 ELSE 0 END) as unpaid_count,
                SUM(CASE WHEN employee_group = ? THEN 1 ELSE 0 END) as staf_count,
                SUM(CASE WHEN employee_group = ? THEN 1 ELSE 0 END) as operasional_count,
                COALESCE(SUM(CASE WHEN employee_group = ? THEN COALESCE(net_salary, 0) ELSE 0 END), 0) as staf_net_total,
                COALESCE(SUM(CASE WHEN employee_group = ? THEN COALESCE(net_salary, 0) ELSE 0 END), 0) as operasional_net_total
            ', [
                'staf',
                PayrollRecord::PAYMENT_PAID,
                PayrollRecord::PAYMENT_PENDING,
                PayrollRecord::PAYMENT_UNPAID,
                PayrollRecord::PAYMENT_PAID,
                PayrollRecord::PAYMENT_PENDING,
                PayrollRecord::PAYMENT_UNPAID,
                'staf',
                'operasional',
                'staf',
                'operasional',
            ])
            ->first();
    }

    /**
     * Scoped SQL KPIs for Borongan summaries.
     *
     * @param array<int, int> $periodIds
     */
    private function queryScopedBoronganKpis(array $periodIds): ?object
    {
        if ($periodIds === [] || !Schema::hasTable('payroll_borongan_summaries')) {
            return null;
        }

        return DB::table('payroll_borongan_summaries')
            ->whereIn('payroll_period_id', $periodIds)
            ->selectRaw('
                COUNT(*) as worker_count,
                COALESCE(SUM(COALESCE(total_payable_wage, COALESCE(total_gross_wage, 0) + COALESCE(pending_wage, 0))), 0) as borongan_payable,
                COALESCE(SUM(paid_wage), 0) as borongan_paid,
                SUM(CASE WHEN payment_status = ? THEN 1 ELSE 0 END) as paid_count,
                SUM(CASE WHEN payment_status = ? THEN 1 ELSE 0 END) as pending_count,
                SUM(CASE WHEN payment_status = ? THEN 1 ELSE 0 END) as unpaid_count
            ', [
                PayrollRecord::PAYMENT_PAID,
                PayrollRecord::PAYMENT_PENDING,
                PayrollRecord::PAYMENT_UNPAID,
            ])
            ->first();
    }

    /**
     * Scoped SQL KPIs for THR records.
     *
     * @param array<int, int> $periodIds
     */
    private function queryScopedThrKpis(array $periodIds): ?object
    {
        if ($periodIds === [] || !Schema::hasTable('payroll_thr_records')) {
            return null;
        }

        return DB::table('payroll_thr_records')
            ->whereIn('payroll_period_id', $periodIds)
            ->selectRaw('
                COUNT(*) as thr_count,
                COALESCE(SUM(thr_amount), 0) as thr_recorded,
                COALESCE(SUM(CASE WHEN payment_status = ? THEN COALESCE(thr_amount, 0) ELSE 0 END), 0) as thr_paid,
                COALESCE(SUM(CASE WHEN payment_status = ? THEN COALESCE(thr_amount, 0) ELSE 0 END), 0) as thr_pending,
                COALESCE(SUM(CASE WHEN payment_status = ? THEN COALESCE(thr_amount, 0) ELSE 0 END), 0) as thr_unpaid,
                SUM(CASE WHEN payment_status = ? THEN 1 ELSE 0 END) as paid_count,
                SUM(CASE WHEN payment_status = ? THEN 1 ELSE 0 END) as pending_count,
                SUM(CASE WHEN payment_status = ? THEN 1 ELSE 0 END) as unpaid_count
            ', [
                PayrollRecord::PAYMENT_PAID,
                PayrollRecord::PAYMENT_PENDING,
                PayrollRecord::PAYMENT_UNPAID,
                PayrollRecord::PAYMENT_PAID,
                PayrollRecord::PAYMENT_PENDING,
                PayrollRecord::PAYMENT_UNPAID,
            ])
            ->first();
    }

    /**
     * Distinct employee count across regular payroll, borongan, and THR within target periods.
     *
     * @param array<int, int> $periodIds
     */
    private function queryDistinctEmployeesInScope(array $periodIds): int
    {
        if ($periodIds === [] || !Schema::hasTable('payroll_records')) {
            return 0;
        }

        $regIds = DB::table('payroll_records')
            ->whereIn('payroll_period_id', $periodIds)
            ->whereNotNull('employee_id')
            ->distinct()
            ->pluck('employee_id');

        $borIds = Schema::hasTable('payroll_borongan_summaries')
            ? DB::table('payroll_borongan_summaries')
                ->whereIn('payroll_period_id', $periodIds)
                ->whereNotNull('employee_id')
                ->distinct()
                ->pluck('employee_id')
            : collect();

        $thrIds = Schema::hasTable('payroll_thr_records')
            ? DB::table('payroll_thr_records')
                ->whereIn('payroll_period_id', $periodIds)
                ->whereNotNull('employee_id')
                ->distinct()
                ->pluck('employee_id')
            : collect();

        $distinctIds = $regIds->merge($borIds)->merge($thrIds)->unique();

        // Include named unlinked borongan workers if employee_id is null
        $unlinkedBorongan = Schema::hasTable('payroll_borongan_summaries')
            ? (int) DB::table('payroll_borongan_summaries')
                ->whereIn('payroll_period_id', $periodIds)
                ->whereNull('employee_id')
                ->distinct()
                ->count('worker_name')
            : 0;

        return $distinctIds->count() + $unlinkedBorongan;
    }

    /**
     * Bounded SQL-aggregated Employee Payroll Summary table (zero N+1).
     *
     * @param array<int, int> $periodIds
     * @return array<int, array<string, mixed>>
     */
    private function queryEmployeeSummaryTable(array $periodIds): array
    {
        if ($periodIds === [] || !Schema::hasTable('payroll_records')) {
            return [];
        }

        $rows = DB::table('payroll_records as pr')
            ->join('payroll_employees as pe', 'pe.id', '=', 'pr.employee_id')
            ->whereIn('pr.payroll_period_id', $periodIds)
            ->groupBy('pr.employee_id', 'pe.name', 'pe.employee_code', 'pe.department', 'pr.employee_group')
            ->selectRaw('
                pr.employee_id,
                pe.name as employee_name,
                pe.employee_code,
                pe.department,
                pr.employee_group,
                COUNT(*) as periods_count,
                COALESCE(SUM(pr.base_salary), 0) as total_base_salary,
                COALESCE(SUM(pr.bonus), 0) as total_bonus,
                COALESCE(SUM(COALESCE(pr.duty_bongkar, 0) + COALESCE(pr.duty_muat, 0) + COALESCE(pr.duty_lembur, 0) + COALESCE(pr.duty_overtime, 0)), 0) as total_duties,
                COALESCE(SUM(pr.absence_deduction), 0) as total_deductions,
                COALESCE(SUM(pr.net_salary), 0) as total_net_salary,
                SUM(CASE WHEN pr.payment_status = ? THEN 1 ELSE 0 END) as paid_count,
                SUM(CASE WHEN pr.payment_status = ? THEN 1 ELSE 0 END) as pending_count,
                SUM(CASE WHEN pr.payment_status = ? THEN 1 ELSE 0 END) as unpaid_count
            ', [
                PayrollRecord::PAYMENT_PAID,
                PayrollRecord::PAYMENT_PENDING,
                PayrollRecord::PAYMENT_UNPAID,
            ])
            ->orderByDesc('total_net_salary')
            ->orderBy('pe.name')
            ->limit(200)
            ->get();

        $thrByEmp = Schema::hasTable('payroll_thr_records')
            ? DB::table('payroll_thr_records')
                ->whereIn('payroll_period_id', $periodIds)
                ->whereNotNull('employee_id')
                ->groupBy('employee_id')
                ->selectRaw('employee_id, COALESCE(SUM(thr_amount), 0) as total_thr, SUM(CASE WHEN payment_status = ? THEN 1 ELSE 0 END) as thr_paid_count', [PayrollRecord::PAYMENT_PAID])
                ->get()
                ->keyBy('employee_id')
            : collect();

        return $rows->map(function ($row) use ($thrByEmp) {
            $thr = $thrByEmp->get($row->employee_id);
            $periodsCount = max(1, (int) $row->periods_count);
            $paid = (int) $row->paid_count;
            $pending = (int) $row->pending_count;
            $unpaid = (int) $row->unpaid_count;

            $status = 'unpaid';
            if ($paid === (int) $row->periods_count && $paid > 0) {
                $status = 'paid';
            } elseif ($paid > 0 || $pending > 0) {
                $status = 'pending';
            }

            return [
                'employee_id' => (int) $row->employee_id,
                'employee_code' => $row->employee_code,
                'name' => $row->employee_name,
                'department' => $row->department,
                'employee_group' => $row->employee_group,
                'periods_count' => (int) $row->periods_count,
                'total_base_salary' => (float) $row->total_base_salary,
                'total_bonus' => (float) $row->total_bonus,
                'total_duties' => (float) $row->total_duties,
                'total_deductions' => (float) $row->total_deductions,
                'total_net_salary' => (float) $row->total_net_salary,
                'avg_net_salary' => round((float) $row->total_net_salary / $periodsCount, 2),
                'total_thr' => (float) ($thr->total_thr ?? 0),
                'paid_count' => $paid,
                'pending_count' => $pending,
                'unpaid_count' => $unpaid,
                'payment_status' => $status,
            ];
        })->values()->all();
    }

    /**
     * Calculate yearly trends across all registered operational years.
     */
    private function calculateYearlyTrends(Collection $allYears): array
    {
        $trends = [];
        foreach ($allYears as $year) {
            $metrics = $this->calculateYearMetrics($year);
            $trends[] = [
                'year' => $year->year,
                'is_archived' => $year->is_archived,
                'omset' => $metrics['financial_summary']['total_omset'],
                'cost' => $metrics['financial_summary']['total_cost'],
                'payroll' => $metrics['financial_summary']['total_payroll'],
                'nett' => $metrics['financial_summary']['total_nett'],
                'margin_pct' => $metrics['financial_summary']['margin_pct'],
                'rm_kg' => $metrics['operational_summary']['total_rm_kg'],
            ];
        }

        return $trends;
    }

    private function emptyFinancialSummary(): array
    {
        return [
            'total_omset' => 0.0,
            'total_rm' => 0.0,
            'total_margin' => 0.0,
            'margin_pct' => 0.0,
            'total_cost' => 0.0,
            'total_payroll' => 0.0,
            'total_payroll_paid' => 0.0,
            'total_payroll_unpaid' => 0.0,
            'total_regular_payroll' => 0.0,
            'total_borongan' => 0.0,
            'total_thr' => 0.0,
            'total_thr_paid' => 0.0,
            'total_meal_allowance' => 0.0,
            'total_nett' => 0.0,
            'total_nett_cash' => 0.0,
            'net_profit_margin_pct' => 0.0,
            'total_bank' => 0.0,
        ];
    }

    private function emptyOperationalSummary(): array
    {
        return [
            'total_rm_kg' => 0.0,
            'total_fillet_kg' => 0.0,
            'rendemen_fillet_pct' => 0.0,
            'total_finished_goods_kg' => 0.0,
            'total_side_product_kg' => 0.0,
            'total_rendemen_pct' => 0.0,
        ];
    }

    private function emptyPayrollOverview(): array
    {
        return [
            'total_payroll_cost' => 0.0,
            'total_payroll_paid' => 0.0,
            'total_payroll_unpaid' => 0.0,
            'regular_payroll_total' => 0.0,
            'borongan_total' => 0.0,
            'thr_total' => 0.0,
            'thr_paid' => 0.0,
            'total_bonuses' => 0.0,
            'total_deductions' => 0.0,
            'employee_count' => 0,
            'active_master_employees' => 0,
            'average_compensation' => 0.0,
            'paid_records_count' => 0,
            'pending_records_count' => 0,
            'unpaid_records_count' => 0,
            'payment_completion_pct' => 0.0,
        ];
    }

    private function emptyMealAllowanceOverview(): array
    {
        return [
            'total_amount' => 0.0,
            'average_per_month' => 0.0,
            'average_per_active_month' => 0.0,
            'active_months_count' => 0,
            'total_entries_count' => 0,
            'total_active_days' => 0,
            'total_quantity_kg' => 0.0,
            'tables_count' => 0,
            'highest_month' => null,
            'lowest_month' => null,
            'has_data' => false,
        ];
    }

    private function emptyMealAllowanceAnalytics(OperationalYear $year, ?int $monthFilter = null): array
    {
        return [
            'year' => $year->year,
            'selected_month' => $monthFilter,
            'is_archived' => $year->is_archived,
            'has_data' => false,
            'summary' => [
                'total_amount' => 0.0,
                'average_per_month' => 0.0,
                'active_months_count' => 0,
                'peak_month_name' => null,
                'peak_month_amount' => 0.0,
                'lowest_month_name' => null,
                'lowest_month_amount' => 0.0,
                'average_per_entry' => 0.0,
                'average_per_day' => 0.0,
                'total_entries_count' => 0,
                'total_active_days' => 0,
                'total_quantity_kg' => 0.0,
                'tables_count' => 0,
            ],
            'chart' => [
                'monthly_bars' => [],
                'average_line' => 0.0,
                'max_amount' => 1.0,
            ],
            'monthly_recap' => [],
        ];
    }

    private function emptyPayrollAnalytics(OperationalYear $year, ?int $monthFilter = null): array
    {
        return [
            'year' => $year->year,
            'selected_month' => $monthFilter,
            'is_archived' => $year->is_archived,
            'has_data' => false,
            'summary' => [
                'total_payroll_cost' => 0.0,
                'total_payroll_paid' => 0.0,
                'total_payroll_unpaid' => 0.0,
                'payment_completion_pct' => 0.0,
                'regular_recorded' => 0.0,
                'regular_paid' => 0.0,
                'borongan_payable' => 0.0,
                'borongan_paid' => 0.0,
                'employee_count' => 0,
                'active_master_employees' => 0,
                'active_periods_count' => 0,
                'average_salary' => 0.0,
                'average_base_salary' => 0.0,
                'total_bonuses' => 0.0,
                'total_duties' => 0.0,
                'total_staff_allowance' => 0.0,
                'total_attendance_deductions' => 0.0,
                'total_thr' => 0.0,
                'thr_paid' => 0.0,
                'thr_unpaid' => 0.0,
            ],
            'charts' => [
                'monthly_payroll_trends' => [],
                'cost_distribution' => [],
                'compensation_composition' => ['by_group' => [], 'by_component' => []],
                'employee_count_trends' => [],
            ],
            'tables' => [
                'employee_summary' => [],
                'payment_status' => [
                    'regular' => ['paid_count' => 0, 'pending_count' => 0, 'unpaid_count' => 0, 'paid_amount' => 0.0, 'pending_amount' => 0.0, 'unpaid_amount' => 0.0],
                    'borongan' => ['paid_count' => 0, 'pending_count' => 0, 'unpaid_count' => 0, 'paid_amount' => 0.0, 'unpaid_amount' => 0.0],
                    'thr' => ['paid_count' => 0, 'pending_count' => 0, 'unpaid_count' => 0, 'paid_amount' => 0.0, 'pending_amount' => 0.0, 'unpaid_amount' => 0.0],
                    'totals' => ['paid_count' => 0, 'pending_count' => 0, 'unpaid_count' => 0, 'total_paid' => 0.0, 'total_unpaid' => 0.0],
                ],
                'monthly_recap' => [],
            ],
        ];
    }
}
