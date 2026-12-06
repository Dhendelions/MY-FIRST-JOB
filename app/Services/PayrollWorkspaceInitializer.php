<?php

namespace App\Services;

use App\Models\MonthlyWorkspace;
use App\Models\OperationalYear;
use App\Models\PayrollAttendance;
use App\Models\PayrollAttendanceDay;
use App\Models\PayrollAuditLog;
use App\Models\PayrollBoronganSummary;
use App\Models\PayrollEmployee;
use App\Models\PayrollPeriod;
use App\Models\PayrollRecord;
use App\Models\PayrollThrRecord;
use App\Services\Payroll\PayrollFormulaParityEngine;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PayrollWorkspaceInitializer
{
    public const DEFAULT_TRIMMING_RATE_PER_KG = 1650.00;
    public const DEFAULT_DAILY_ALLOWANCE_CONSTANT = 250000.00;
    public const DEFAULT_STAFF_ALLOWANCE_CONSTANT = 500000.00;
    public const DEFAULT_PAYROLL_TARGET_BUDGET = 50000000.00;
    public const DEFAULT_TRIMMING_TARGET_BUDGET = 10000000.00;
    public const DEFAULT_WORK_DAYS = 26;

    /**
     * Initialize an empty PayrollPeriod integrated into an existing MonthlyWorkspace
     * and OperationalYear without importing sample data or copying prior transactions.
     *
     * @param MonthlyWorkspace $workspace
     * @param array<int, int|string> $selectedEmployeeIds Explicitly selected employee master IDs
     * @param array<string, mixed> $options Optional default calculation setting overrides
     * @return PayrollPeriod
     */
    public function initializePeriod(
        MonthlyWorkspace $workspace,
        array $selectedEmployeeIds = [],
        array $options = []
    ): PayrollPeriod {
        return DB::transaction(function () use ($workspace, $selectedEmployeeIds, $options) {
            $workspace->loadMissing('year');
            $yearNumber = (int) ($workspace->year?->year ?? date('Y'));
            $monthNumber = (int) $workspace->month;

            [$cutOffStart, $cutOffEnd, $cycleDates] = $this->buildCutOffCycle($yearNumber, $monthNumber);
            $calendarDays = (int) ($options['calendar_days'] ?? count($cycleDates));
            $workDays = (int) ($options['work_days'] ?? self::DEFAULT_WORK_DAYS);
            $trimmingRate = (float) ($options['trimming_rate_per_kg'] ?? self::DEFAULT_TRIMMING_RATE_PER_KG);
            $dailyAllowanceConst = (float) ($options['daily_allowance_constant'] ?? self::DEFAULT_DAILY_ALLOWANCE_CONSTANT);
            $staffAllowanceConst = (float) ($options['staff_allowance_constant'] ?? self::DEFAULT_STAFF_ALLOWANCE_CONSTANT);
            $payrollBudget = (float) ($options['payroll_target_budget'] ?? self::DEFAULT_PAYROLL_TARGET_BUDGET);
            $trimmingBudget = (float) ($options['trimming_target_budget'] ?? self::DEFAULT_TRIMMING_TARGET_BUDGET);

            $worksheetConfigs = $this->buildDefaultWorksheetConfigs(
                $cycleDates,
                $calendarDays,
                $workDays,
                $trimmingRate,
                $dailyAllowanceConst,
                $staffAllowanceConst,
                $payrollBudget,
                $trimmingBudget
            );

            $existing = PayrollPeriod::where('monthly_workspace_id', $workspace->id)->first();
            $wasRecentlyCreated = false;

            if ($existing) {
                $period = $existing;
            } else {
                $period = PayrollPeriod::create([
                    'operational_year_id' => $workspace->year_id,
                    'monthly_workspace_id' => $workspace->id,
                    'cut_off_start_date' => $cutOffStart->toDateString(),
                    'cut_off_end_date' => $cutOffEnd->toDateString(),
                    'calendar_days' => $calendarDays,
                    'work_days' => $workDays,
                    'trimming_rate_per_kg' => $trimmingRate,
                    'daily_allowance_constant' => $dailyAllowanceConst,
                    'staff_allowance_constant' => $staffAllowanceConst,
                    'payroll_target_budget' => $payrollBudget,
                    'trimming_target_budget' => $trimmingBudget,
                    'worksheet_configs' => $worksheetConfigs,
                    'external_dependency_status' => [
                        'completeness_status' => 'unresolved_external_references',
                        'unresolved_formula_count' => 33,
                        'references' => PayrollFormulaParityEngine::externalReferenceCatalog(),
                    ],
                    'status' => PayrollPeriod::STATUS_DRAFT,
                ]);
                $wasRecentlyCreated = true;

                PayrollAuditLog::record(
                    $period->id,
                    'period_initialized',
                    PayrollPeriod::class,
                    $period->id,
                    "Inisialisasi struktur kosong modul Payroll (Absensi, Borongan, Payroll, THR) untuk periode {$workspace->name} {$yearNumber}.",
                    null,
                    [
                        'cut_off_start_date' => $cutOffStart->toDateString(),
                        'cut_off_end_date' => $cutOffEnd->toDateString(),
                        'calendar_days' => $calendarDays,
                        'work_days' => $workDays,
                        'trimming_rate_per_kg' => $trimmingRate,
                    ]
                );
            }

            if ($selectedEmployeeIds !== []) {
                $this->assignEmployees($period, $selectedEmployeeIds, $cycleDates);
            } elseif (!($options['skip_template_employees'] ?? false)) {
                $this->ensureTemplateRosterForPeriod($period, $cycleDates);
            }

            return $period->fresh();
        });
    }

    /**
     * Initialize Payroll periods for all monthly workspaces in an OperationalYear.
     */
    public function initializeYearPeriods(
        OperationalYear $operationalYear,
        array $selectedEmployeeIds = [],
        array $options = []
    ): Collection {
        return DB::transaction(function () use ($operationalYear, $selectedEmployeeIds, $options) {
            $workspaces = $operationalYear->monthlyWorkspaces()->orderBy('month')->get();
            $periods = collect();

            foreach ($workspaces as $workspace) {
                $periods->push($this->initializePeriod($workspace, $selectedEmployeeIds, $options));
            }

            return $periods;
        });
    }

    /**
     * Idempotently attach explicitly selected active employees to a PayrollPeriod
     * across Absensi, Payroll, THR, and (if borongan) Borongan Summary worksheets
     * with empty operational transaction values.
     *
     * @param PayrollPeriod $period
     * @param array<int, int|string> $employeeIds
     * @param array<int, array<string, mixed>>|null $cycleDates
     * @return array<string, int>
     */
    public function assignEmployees(
        PayrollPeriod $period,
        array $employeeIds,
        ?array $cycleDates = null
    ): array {
        $ids = array_values(array_unique(array_filter(array_map('intval', $employeeIds), fn (int $id) => $id > 0)));
        if ($ids === []) {
            return ['attendances' => 0, 'attendance_days' => 0, 'payroll_records' => 0, 'thr_records' => 0, 'borongan_summaries' => 0];
        }

        if ($cycleDates === null) {
            $workspace = $period->monthlyWorkspace()->with('year')->first();
            if ($workspace && $workspace->year) {
                [, , $cycleDates] = $this->buildCutOffCycle((int) $workspace->year->year, (int) $workspace->month);
            } else {
                $cycleDates = $this->buildCycleDatesFromBounds($period->cut_off_start_date, $period->cut_off_end_date, $period->calendar_days);
            }
        }

        return DB::transaction(function () use ($period, $ids, $cycleDates) {
            $employees = PayrollEmployee::query()
                ->whereIn('id', $ids)
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            $createdCounts = [
                'attendances' => 0,
                'attendance_days' => 0,
                'payroll_records' => 0,
                'thr_records' => 0,
                'borongan_summaries' => 0,
            ];

            $usedOpsOrders = $period->records()
                ->where('employee_group', '!=', 'staf')
                ->pluck('row_order')
                ->map(fn ($v) => (int) $v)
                ->all();
            $nextOpsSlot = 24;
            while (in_array($nextOpsSlot, $usedOpsOrders, true)) {
                $nextOpsSlot++;
            }

            foreach ($employees as $employee) {
                $existingRec = PayrollRecord::where('payroll_period_id', $period->id)
                    ->where('employee_id', $employee->id)
                    ->first();

                if ($existingRec) {
                    $rowOrder = (int) $existingRec->row_order;
                } elseif ($employee->sort_order > 0) {
                    $rowOrder = (int) $employee->sort_order;
                } else {
                    while (in_array($nextOpsSlot, $usedOpsOrders, true)) {
                        $nextOpsSlot++;
                    }
                    $rowOrder = $nextOpsSlot;
                    $usedOpsOrders[] = $rowOrder;
                }

                if ($employee->role_type === PayrollEmployee::ROLE_BORONGAN) {
                    $summary = PayrollBoronganSummary::firstOrCreate(
                        [
                            'payroll_period_id' => $period->id,
                            'worker_name' => $employee->name,
                        ],
                        [
                            'employee_id' => $employee->id,
                            'total_rm_kg' => null,
                            'total_hasil_kg' => null,
                            'total_gross_wage' => null,
                            'average_yield_percentage' => null,
                            'pending_wage' => null,
                            'total_payable_wage' => null,
                            'paid_wage' => null,
                            'difference_wage' => null,
                            'payment_status' => 'unpaid',
                        ]
                    );

                    if ($summary->wasRecentlyCreated) {
                        $createdCounts['borongan_summaries']++;
                    }
                    continue;
                }

                // 1. Absensi record (unfilled cells stay null; never copies previous month transactions)
                $attendance = PayrollAttendance::firstOrCreate(
                    [
                        'payroll_period_id' => $period->id,
                        'employee_id' => $employee->id,
                    ],
                    [
                        'row_order' => $rowOrder,
                        'total_bongkar' => null,
                        'total_muat' => null,
                        'total_lembur' => null,
                        'total_overtime' => null,
                        'total_absen' => null,
                        'net_productivity' => null,
                        'previous_accumulated_absen' => null,
                        'grand_total_absen' => null,
                    ]
                );

                if ($attendance->wasRecentlyCreated) {
                    $createdCounts['attendances']++;
                }

                $existingDayNumbers = $attendance->days()->pluck('day_number')->all();
                $dayRows = [];
                $now = now();
                foreach ($cycleDates as $dayMeta) {
                    $dayNumber = (int) $dayMeta['day_number'];
                    if (in_array($dayNumber, $existingDayNumbers, true)) {
                        continue;
                    }
                    $dayRows[] = [
                        'payroll_attendance_id' => $attendance->id,
                        'day_number' => $dayNumber,
                        'date' => $dayMeta['date'],
                        'bongkar' => null,
                        'muat' => null,
                        'lembur' => null,
                        'overtime' => null,
                        'absen' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
                if ($dayRows !== []) {
                    PayrollAttendanceDay::insert($dayRows);
                    $createdCounts['attendance_days'] += count($dayRows);
                }

                // 2. Monthly Payroll record (empty operational cells stay null; snapshots configured master salary if > 0)
                $baseSalary = (float) ($employee->base_salary ?? 0) > 0 ? $employee->base_salary : null;
                $refSalary = (float) ($employee->reference_base_salary ?? 0) > 0 ? $employee->reference_base_salary : null;
                $fixedAllowance = (float) ($employee->fixed_allowance ?? 0) > 0 ? $employee->fixed_allowance : null;
                $staffAllowance = (float) ($employee->staff_allowance ?? 0) > 0 ? $employee->staff_allowance : null;

                $payrollRecord = PayrollRecord::firstOrCreate(
                    [
                        'payroll_period_id' => $period->id,
                        'employee_id' => $employee->id,
                    ],
                    [
                        'row_order' => $rowOrder,
                        'employee_group' => $employee->role_type === PayrollEmployee::ROLE_STAF ? 'staf' : 'operasional',
                        'base_salary' => $baseSalary,
                        'reference_base_salary' => $refSalary,
                        'salary_variance' => null,
                        'bonus' => null,
                        'duty_bongkar' => null,
                        'duty_muat' => null,
                        'duty_lembur' => null,
                        'duty_overtime' => null,
                        'absence_deduction' => null,
                        'allowances_total' => $fixedAllowance,
                        'staff_allowance' => $staffAllowance,
                        'staff_total_salary' => null,
                        'daily_allowance_factor' => $period->daily_allowance_constant ?? self::DEFAULT_DAILY_ALLOWANCE_CONSTANT,
                        'gross_salary' => null,
                        'net_salary' => null,
                        'rate_per_calendar_day' => null,
                        'rate_per_calendar_day_net' => null,
                        'rate_per_work_day' => null,
                        'rate_per_work_day_net' => null,
                        'adjusted_daily_rate' => null,
                        'payment_status' => PayrollRecord::PAYMENT_UNPAID,
                    ]
                );

                if ($payrollRecord->wasRecentlyCreated) {
                    $createdCounts['payroll_records']++;
                }

                // 3. THR record (empty operational cells stay null; references employee master)
                if ($employee->eligible_for_thr) {
                    $thrRecord = PayrollThrRecord::firstOrCreate(
                        [
                            'payroll_period_id' => $period->id,
                            'employee_id' => $employee->id,
                        ],
                        [
                            'row_order' => $rowOrder,
                            'base_salary' => $baseSalary,
                            'service_months' => null,
                            'thr_amount' => null,
                            'payment_status' => PayrollRecord::PAYMENT_UNPAID,
                        ]
                    );

                    if ($thrRecord->wasRecentlyCreated) {
                        $createdCounts['thr_records']++;
                    }
                }
            }

            if (array_sum($createdCounts) > 0) {
                PayrollAuditLog::record(
                    $period->id,
                    'employees_assigned',
                    PayrollPeriod::class,
                    $period->id,
                    'Penetapan referensi karyawan terpilih ke lembar kerja Payroll kosong.',
                    null,
                    ['employee_ids' => $ids, 'created' => $createdCounts]
                );

                ActivityLogger::logPayrollAction(
                    'payroll_employees_assigned',
                    'Penetapan karyawan terpilih ke periode Payroll.',
                    $period,
                    ['period_id' => $period->id, 'count' => count($ids)]
                );
            }

            return $createdCounts;
        });
    }

    /**
     * Build authentic 21st-of-previous-month to 20th-of-current-month cut-off dates.
     *
     * @return array{0: Carbon, 1: Carbon, 2: array<int, array<string, mixed>>}
     */
    public function buildCutOffCycle(int $year, int $month): array
    {
        $end = Carbon::create($year, $month, 20)->startOfDay();
        $start = Carbon::create($year, $month, 1)->subMonthNoOverflow()->day(21)->startOfDay();

        $dates = [];
        $cursor = $start->copy();
        $dayNumber = 1;
        while ($cursor->lte($end)) {
            $dates[] = [
                'day_number' => $dayNumber,
                'date' => $cursor->toDateString(),
                'label' => $cursor->format('j'),
                'is_sunday' => $cursor->isSunday(),
            ];
            $cursor->addDay();
            $dayNumber++;
        }

        return [$start, $end, $dates];
    }

    /**
     * Authoritative preserved employee roster & section ordering extracted from `Payroll.xlsx`.
     * All compensation & transaction defaults remain empty (0 / null) per Empty Template rules.
     *
     * @return array<string, array<int, array<string, mixed>>>
     */
    public static function templateRosterDefinition(): array
    {
        return [
            'staf' => [
                ['row_order' => 2, 'code' => 'TPL-STF-02', 'name' => 'Dian'],
                ['row_order' => 4, 'code' => 'TPL-STF-04', 'name' => 'Mas Yoyok'],
            ],
            'operasional' => [
                ['row_order' => 1,  'code' => 'TPL-OPS-01', 'name' => 'Dewo'],
                ['row_order' => 2,  'code' => 'TPL-OPS-02', 'name' => 'Rehan'],
                ['row_order' => 3,  'code' => 'TPL-OPS-03', 'name' => 'Kevin'],
                ['row_order' => 4,  'code' => 'TPL-OPS-04', 'name' => 'Chandra'],
                ['row_order' => 5,  'code' => 'TPL-OPS-05', 'name' => 'Vico'],
                ['row_order' => 6,  'code' => 'TPL-OPS-06', 'name' => 'Ana'],
                ['row_order' => 7,  'code' => 'TPL-OPS-07', 'name' => 'Tegar'],
                ['row_order' => 8,  'code' => 'TPL-OPS-08', 'name' => 'Effendi'],
                ['row_order' => 9,  'code' => 'TPL-OPS-09', 'name' => 'Hilfi'],
                ['row_order' => 10, 'code' => 'TPL-OPS-10', 'name' => 'Fajar'],
                ['row_order' => 11, 'code' => 'TPL-OPS-11', 'name' => 'Permadi'],
                ['row_order' => 12, 'code' => 'TPL-OPS-12', 'name' => 'Agus'],
                ['row_order' => 13, 'code' => 'TPL-OPS-13', 'name' => 'Khrisna'],
                ['row_order' => 14, 'code' => 'TPL-OPS-14', 'name' => 'Aga'],
                ['row_order' => 15, 'code' => 'TPL-OPS-15', 'name' => 'Yohanes'],
                ['row_order' => 16, 'code' => 'TPL-OPS-16', 'name' => 'Nanda'],
                ['row_order' => 17, 'code' => 'TPL-OPS-17', 'name' => 'Sandy'],
                ['row_order' => 18, 'code' => 'TPL-OPS-18', 'name' => 'Aditya'],
                ['row_order' => 19, 'code' => 'TPL-OPS-19', 'name' => 'Rahmadi'],
                ['row_order' => 20, 'code' => 'TPL-OPS-20', 'name' => 'Purnomo'],
                ['row_order' => 21, 'code' => 'TPL-OPS-21', 'name' => 'Rifdan'],
                ['row_order' => 22, 'code' => 'TPL-OPS-22', 'name' => 'Putra'],
                ['row_order' => 23, 'code' => 'TPL-OPS-23', 'name' => 'Orlando'],
            ],
            'borongan' => [
                ['row_order' => 1, 'code' => 'TPL-BOR-01', 'name' => 'B Har'],
                ['row_order' => 2, 'code' => 'TPL-BOR-02', 'name' => 'B Katri'],
                ['row_order' => 3, 'code' => 'TPL-BOR-03', 'name' => 'Tika'],
            ],
        ];
    }

    /**
     * Idempotently preserve the original Excel employee names and exact order in a clean empty period.
     * Never populates sample salaries, daily attendance numbers, borongan quantities, or THR amounts.
     */
    public function ensureTemplateRosterForPeriod(PayrollPeriod $period, ?array $cycleDates = null): void
    {
        if ($cycleDates === null) {
            $workspace = $period->monthlyWorkspace()->with('year')->first();
            if ($workspace && $workspace->year) {
                [, , $cycleDates] = $this->buildCutOffCycle((int) $workspace->year->year, (int) $workspace->month);
            } else {
                $cycleDates = $this->buildCycleDatesFromBounds($period->cut_off_start_date, $period->cut_off_end_date, $period->calendar_days);
            }
        }

        $roster = self::templateRosterDefinition();
        $now = now();

        // 1. Staf (Payroll top rows 2..5 only; absent from Absensi)
        foreach ($roster['staf'] as $def) {
            $emp = $this->firstOrCreateTemplateEmployee($def['code'], $def['name'], PayrollEmployee::ROLE_STAF, $def['row_order'], false);
            PayrollRecord::firstOrCreate(
                ['payroll_period_id' => $period->id, 'employee_id' => $emp->id],
                [
                    'row_order' => $def['row_order'],
                    'employee_group' => 'staf',
                    'daily_allowance_factor' => $period->daily_allowance_constant ?? self::DEFAULT_DAILY_ALLOWANCE_CONSTANT,
                    'payment_status' => PayrollRecord::PAYMENT_UNPAID,
                ]
            );
        }

        // 2. Operasional (Absensi rows 3..25, Payroll rows 6..28, THR rows 2..24)
        $dayRowsToInsert = [];
        foreach ($roster['operasional'] as $def) {
            $emp = $this->firstOrCreateTemplateEmployee($def['code'], $def['name'], PayrollEmployee::ROLE_OPERASIONAL, $def['row_order'], true);

            $att = PayrollAttendance::firstOrCreate(
                ['payroll_period_id' => $period->id, 'employee_id' => $emp->id],
                ['row_order' => $def['row_order']]
            );

            if ($att->wasRecentlyCreated) {
                foreach ($cycleDates as $dayMeta) {
                    $dayRowsToInsert[] = [
                        'payroll_attendance_id' => $att->id,
                        'day_number' => (int) $dayMeta['day_number'],
                        'date' => $dayMeta['date'],
                        'bongkar' => null,
                        'muat' => null,
                        'lembur' => null,
                        'overtime' => null,
                        'absen' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            PayrollRecord::firstOrCreate(
                ['payroll_period_id' => $period->id, 'employee_id' => $emp->id],
                [
                    'row_order' => $def['row_order'],
                    'employee_group' => 'operasional',
                    'daily_allowance_factor' => $period->daily_allowance_constant ?? self::DEFAULT_DAILY_ALLOWANCE_CONSTANT,
                    'payment_status' => PayrollRecord::PAYMENT_UNPAID,
                ]
            );

            PayrollThrRecord::firstOrCreate(
                ['payroll_period_id' => $period->id, 'employee_id' => $emp->id],
                [
                    'row_order' => $def['row_order'],
                    'payment_status' => PayrollRecord::PAYMENT_UNPAID,
                ]
            );
        }

        if ($dayRowsToInsert !== []) {
            foreach (array_chunk($dayRowsToInsert, 250) as $chunk) {
                PayrollAttendanceDay::insert($chunk);
            }
        }

        // 3. Borongan workers (empty summaries ready for batch calculation & Pendingan/Paid)
        foreach ($roster['borongan'] as $def) {
            $emp = $this->firstOrCreateTemplateEmployee($def['code'], $def['name'], PayrollEmployee::ROLE_BORONGAN, $def['row_order'], false);
            PayrollBoronganSummary::firstOrCreate(
                ['payroll_period_id' => $period->id, 'worker_name' => $emp->name],
                [
                    'employee_id' => $emp->id,
                    'payment_status' => PayrollRecord::PAYMENT_UNPAID,
                ]
            );
        }
    }

    private function firstOrCreateTemplateEmployee(
        string $code,
        string $name,
        string $roleType,
        int $sortOrder,
        bool $eligibleForThr
    ): PayrollEmployee {
        $existing = PayrollEmployee::withTrashed()
            ->where('employee_code', $code)
            ->first();

        if ($existing) {
            if ($existing->trashed()) {
                $existing->restore();
            }
            return $existing;
        }

        return PayrollEmployee::create([
            'employee_code' => $code,
            'name' => $name,
            'department' => $roleType === PayrollEmployee::ROLE_STAF ? 'Manajemen' : 'Produksi',
            'role_type' => $roleType,
            'base_salary' => 0.00,
            'reference_base_salary' => 0.00,
            'daily_allowance' => 0.00,
            'fixed_allowance' => 0.00,
            'staff_allowance' => 0.00,
            'default_bonus' => 0.00,
            'eligible_for_thr' => $eligibleForThr,
            'is_active' => true,
            'sort_order' => $sortOrder,
        ]);
    }

    private function buildCycleDatesFromBounds(?Carbon $start, ?Carbon $end, int $fallbackDays): array
    {
        if ($start && $end && $start->lte($end)) {
            $dates = [];
            $cursor = $start->copy();
            $dayNumber = 1;
            while ($cursor->lte($end)) {
                $dates[] = [
                    'day_number' => $dayNumber,
                    'date' => $cursor->toDateString(),
                    'label' => $cursor->format('d'),
                ];
                $cursor->addDay();
                $dayNumber++;
            }
            return $dates;
        }

        $dates = [];
        for ($i = 1; $i <= max(1, $fallbackDays); $i++) {
            $dates[] = [
                'day_number' => $i,
                'date' => null,
                'label' => (string) $i,
            ];
        }

        return $dates;
    }

    private function buildDefaultWorksheetConfigs(
        array $cycleDates,
        int $calendarDays,
        int $workDays,
        float $trimmingRate,
        float $dailyAllowanceConst,
        float $staffAllowanceConst,
        float $payrollBudget,
        float $trimmingBudget
    ): array {
        return [
            'absensi' => [
                'initialized' => true,
                'sub_columns' => ['bongkar', 'muat', 'lembur', 'overtime', 'absen'],
                'cycle_days_count' => count($cycleDates),
                'cycle_dates' => $cycleDates,
                'previous_absence_roll_forward' => false,
            ],
            'borongan' => [
                'initialized' => true,
                'trimming_rate_per_kg' => $trimmingRate,
                'trimming_target_budget' => $trimmingBudget,
                'metrics' => ['raw_material_kg', 'fillet_yield_kg', 'wage_rupiah', 'average_kg', 'yield_percentage'],
                'reconciliation_rows' => ['total', 'pendingan', 'grand_total', 'paid', 'selisih'],
            ],
            'payroll' => [
                'initialized' => true,
                'calendar_days' => $calendarDays,
                'work_days' => $workDays,
                'daily_allowance_constant' => $dailyAllowanceConst,
                'staff_allowance_constant' => $staffAllowanceConst,
                'payroll_target_budget' => $payrollBudget,
                'components' => [
                    'base_salary',
                    'reference_base_salary',
                    'salary_variance',
                    'bonus',
                    'duty_bongkar',
                    'duty_muat',
                    'duty_lembur',
                    'duty_overtime',
                    'absence_deduction',
                    'staff_allowance',
                ],
            ],
            'thr' => [
                'initialized' => true,
                'full_service_months' => 12,
                'calculation_mode' => 'pro_rata_months_of_service',
            ],
        ];
    }
}
