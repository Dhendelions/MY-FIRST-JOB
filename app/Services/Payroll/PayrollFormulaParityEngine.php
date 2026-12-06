<?php

namespace App\Services\Payroll;

use App\Models\PayrollPeriod;

/**
 * Authoritative Excel Formula Parity Engine for Dadhen Mandiri Payroll.
 *
 * Implements exact mathematical parity with `DATA & TEMPLATE EXCELL/Payroll.xlsx` (`Nop Payrol.xlsx`),
 * preserves blank-vs-zero semantics, avoids `#DIV/0!`/`#VALUE!`, and explicitly catalogs all 33
 * unresolved external workbook references without inventing replacement values.
 */
class PayrollFormulaParityEngine
{
    /**
     * Exact inventory of the 33 external workbook references discovered in Payroll.xlsx
     * whose source workbooks are not present in the workspace.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function externalReferenceCatalog(): array
    {
        return [
            [
                'sheet' => 'Absensi',
                'cells' => 'FJ3:FJ23 (21 formulas)',
                'excel_formula_pattern' => '=FI{row}+[1]Absensi!FK{row}',
                'missing_workbook' => 'April Payrol.xlsx',
                'missing_workbook_path' => '/Users/LENOVO/Documents/DATA DIGITAL/4.April 26/April Payrol.xlsx',
                'missing_worksheet' => 'Absensi',
                'missing_range' => 'FK3:FK23',
                'expected_dependency' => 'Prior month cumulative absence carry-forward balance per employee row.',
                'resolution_mode' => 'requires_clarification_or_explicit_input',
            ],
            [
                'sheet' => 'Payroll',
                'cells' => 'K32, L32, O32, P32, Q32 (5 formulas)',
                'excel_formula_pattern' => '=[2]Mei!FH21 .. FL21',
                'missing_workbook' => 'Absensi 2024.xlsx',
                'missing_workbook_path' => '/Users/LENOVO/Documents/Dhaden Kurnia Abadi/dd/Profit/2024/Absensi 2024.xlsx',
                'missing_worksheet' => 'Mei',
                'missing_range' => 'FH21:FL21',
                'expected_dependency' => 'External 2024 Mei attendance summary block (columns FH..FL at row 21).',
                'resolution_mode' => 'unresolved_missing_workbook',
            ],
            [
                'sheet' => 'Payroll',
                'cells' => 'K34, L34, O34, P34, Q34 (5 formulas)',
                'excel_formula_pattern' => '=[3]Mei!FH25 .. FL25',
                'missing_workbook' => 'Absensi 2025.xlsx',
                'missing_workbook_path' => '/Users/LENOVO/Documents/Dhaden Kurnia Abadi/dd/Profit/2025/Absensi 2025.xlsx',
                'missing_worksheet' => 'Mei',
                'missing_range' => 'FH25:FL25',
                'expected_dependency' => 'External 2025 Mei attendance summary block (columns FH..FL at row 25).',
                'resolution_mode' => 'unresolved_missing_workbook',
            ],
            [
                'sheet' => 'Payroll',
                'cells' => 'R34, S34 (2 formulas)',
                'excel_formula_pattern' => '=[2]Des!FM23, =[2]Des!FN23',
                'missing_workbook' => 'Absensi 2024.xlsx',
                'missing_workbook_path' => '/Users/LENOVO/Documents/Dhaden Kurnia Abadi/dd/Profit/2024/Absensi 2024.xlsx',
                'missing_worksheet' => 'Des',
                'missing_range' => 'FM23:FN23',
                'expected_dependency' => 'External 2024 Desember summary block (columns FM..FN at row 23).',
                'resolution_mode' => 'unresolved_missing_workbook',
            ],
        ];
    }

    /**
     * Documented workbook formula discrepancies / structural quirks in Payroll.xlsx
     * that require confirmation before applying normalized defaults unconditionally.
     *
     * @return array<int, array<string, string>>
     */
    public static function workbookDiscrepancyCatalog(): array
    {
        return [
            [
                'sheet' => 'Absensi',
                'cells' => 'FE19:FE26',
                'detail' => 'Rows 19..26 reference L{row} (Day 22 Absen) instead of K{row} (Day 22 Overtime) and omit EU{row} (Day 19 Overtime), unlike FE3:FE18.',
            ],
            [
                'sheet' => 'Borongan',
                'cells' => 'O15',
                'detail' => 'Formula `=N15*I$1` references empty cell `I$1` (0) instead of `D$1` (1650).',
            ],
            [
                'sheet' => 'Borongan',
                'cells' => 'F3:F21, K3:K21, P3:P21 (Average)',
                'detail' => 'Columns F, K, P are titled "Average" but contain zero formulas or values in the reference workbook.',
            ],
            [
                'sheet' => 'Borongan',
                'cells' => 'T10, T12, V12, V17',
                'detail' => 'T10 sums rows 10 and 11 (`=D10+I10+N10+D11+I11+N11`), while T12 contains a space `" "` causing `#VALUE!` in V12 and V17.',
            ],
            [
                'sheet' => 'Payroll',
                'cells' => 'L30',
                'detail' => '`=SUM(L6:L21)` only sums rows 6..21 instead of 6..29.',
            ],
            [
                'sheet' => 'THR',
                'cells' => 'E2:E25',
                'detail' => 'No formula exists per employee row in THR; only `E26 = SUM(E2:E25)` is defined in the workbook.',
            ],
        ];
    }

    /**
     * Return full formula completeness / unresolved dependency payload for a period.
     * Always reports `has_unresolved_external_references => true` until external workbooks
     * or business resolutions are provided by the Owner.
     */
    public function evaluateExternalDependencyState(PayrollPeriod $period): array
    {
        $catalog = self::externalReferenceCatalog();

        return [
            'completeness_status' => 'unresolved_external_references',
            'has_unresolved_external_references' => true,
            'unresolved_formula_count' => 33,
            'external_references' => $catalog,
            'workbook_discrepancies' => self::workbookDiscrepancyCatalog(),
            'period_id' => $period->id,
        ];
    }

    /**
     * ABSENSI PARITY:
     * Compute category totals (FB..FF), net productivity (FG = (FB+FC+FD+FE)-FF),
     * and cumulative absence (FJ = FI + prior_fk) if prior balance is explicitly available.
     *
     * Blank-vs-zero rule: if a category has zero non-null daily entries across the cycle,
     * its total stays `null` (blank). Once at least one entry exists in a category, missing
     * days in that row do not distort the sum (empty = blank, explicit 0 = 0).
     *
     * @param iterable<int, object> $days
     * @param int|null $priorAccumulatedAbsen Explicit prior balance from external/previous source; null if unresolved
     * @return array<string, int|null>
     */
    public function evaluateAttendanceRow(iterable $days, ?int $priorAccumulatedAbsen = null): array
    {
        $categories = ['bongkar', 'muat', 'lembur', 'overtime', 'absen'];
        $sums = array_fill_keys($categories, 0);
        $hasInput = array_fill_keys($categories, false);

        foreach ($days as $day) {
            foreach ($categories as $cat) {
                $val = $day->{$cat};
                if ($val !== null && $val !== '') {
                    $hasInput[$cat] = true;
                    $sums[$cat] += (int) $val;
                }
            }
        }

        $totalBongkar = $hasInput['bongkar'] ? $sums['bongkar'] : null;
        $totalMuat = $hasInput['muat'] ? $sums['muat'] : null;
        $totalLembur = $hasInput['lembur'] ? $sums['lembur'] : null;
        $totalOvertime = $hasInput['overtime'] ? $sums['overtime'] : null;
        $totalAbsen = $hasInput['absen'] ? $sums['absen'] : null;

        $anyDutyOrAbsen = $hasInput['bongkar'] || $hasInput['muat'] || $hasInput['lembur'] || $hasInput['overtime'] || $hasInput['absen'];

        // Excel FG_i = (FB_i + FC_i + FD_i + FE_i) - FF_i
        $netProductivity = $anyDutyOrAbsen
            ? (($sums['bongkar'] + $sums['muat'] + $sums['lembur'] + $sums['overtime']) - $sums['absen'])
            : null;

        // Excel FJ_i = FI_i + [1]Absensi!FK_i
        // Only calculated when BOTH current absen / FI input AND explicit prior balance exist.
        // Never invent missing [1]Absensi!FK values!
        $grandTotalAbsen = ($totalAbsen !== null && $priorAccumulatedAbsen !== null)
            ? ($totalAbsen + $priorAccumulatedAbsen)
            : null;

        return [
            'total_bongkar' => $totalBongkar,
            'total_muat' => $totalMuat,
            'total_lembur' => $totalLembur,
            'total_overtime' => $totalOvertime,
            'total_absen' => $totalAbsen,
            'net_productivity' => $netProductivity,
            'grand_total_absen' => $grandTotalAbsen,
        ];
    }

    /**
     * BORONGAN ITEM PARITY:
     * - E/J/O: `=Hasil * Rate` (`fillet_yield_kg * rate_per_kg`)
     * - G/L/Q: `=Hasil / Rm%` -> `(fillet_yield_kg / raw_material_kg) * 100`
     *   Returns `null` instead of `#DIV/0!` when `raw_material_kg` is blank or `<= 0`.
     */
    public function evaluateBoronganItem(
        int|float|string|null $rawMaterialKg,
        int|float|string|null $filletYieldKg,
        int|float|string $ratePerKg
    ): array {
        $hasil = DecimalMath::normalize($filletYieldKg);
        $rm = DecimalMath::normalize($rawMaterialKg);
        $rate = DecimalMath::normalize($ratePerKg) ?? '0';

        // Wage = Hasil * Rate (null if Hasil is blank)
        $wageRupiah = $hasil !== null
            ? DecimalMath::round(DecimalMath::mul($hasil, $rate), 2)
            : null;

        // Yield % = (Hasil / Rm) * 100 (null if Hasil or Rm is blank, or Rm <= 0)
        $yieldPercentage = null;
        if ($hasil !== null && $rm !== null && DecimalMath::comp($rm, '0') > 0) {
            $ratio = DecimalMath::div($hasil, $rm);
            if ($ratio !== null) {
                $yieldPercentage = DecimalMath::round(DecimalMath::mul($ratio, '100'), 2);
            }
        }

        return [
            'wage_rupiah' => $wageRupiah,
            'yield_percentage' => $yieldPercentage,
        ];
    }

    /**
     * BORONGAN BATCH PARITY:
     * - R: `=C + H + M` (sum of worker `raw_material_kg`)
     * - S: `=R / B%` (`(R / batch.raw_material_kg) * 100`)
     * - T: `=D + I + N` (sum of worker `fillet_yield_kg`)
     * - U: `=T / B%` (`(T / batch.raw_material_kg) * 100`)
     * - V: `=D$1 * T` (`rate_per_kg * T`)
     *
     * @param iterable<int, object> $items
     */
    public function evaluateBoronganBatch(
        int|float|string|null $batchRawMaterialKg,
        int|float|string $ratePerKg,
        iterable $items
    ): array {
        $rmList = [];
        $hasilList = [];

        foreach ($items as $item) {
            $rmList[] = $item->raw_material_kg;
            $hasilList[] = $item->fillet_yield_kg;
        }

        $totalAssignedBahan = DecimalMath::sumNonNull($rmList, 2);
        $totalYieldHasil = DecimalMath::sumNonNull($hasilList, 2);
        $batchRm = DecimalMath::normalize($batchRawMaterialKg);
        $rate = DecimalMath::normalize($ratePerKg) ?? '0';

        $assignedPct = null;
        if ($totalAssignedBahan !== null && $batchRm !== null && DecimalMath::comp($batchRm, '0') > 0) {
            $ratio = DecimalMath::div($totalAssignedBahan, $batchRm);
            $assignedPct = $ratio !== null ? DecimalMath::round(DecimalMath::mul($ratio, '100'), 2) : null;
        }

        $yieldPct = null;
        if ($totalYieldHasil !== null && $batchRm !== null && DecimalMath::comp($batchRm, '0') > 0) {
            $ratio = DecimalMath::div($totalYieldHasil, $batchRm);
            $yieldPct = $ratio !== null ? DecimalMath::round(DecimalMath::mul($ratio, '100'), 2) : null;
        }

        // Excel V_r = D$1 * T_r (remains null when T_r is null)
        $totalRupiah = $totalYieldHasil !== null
            ? DecimalMath::round(DecimalMath::mul($rate, $totalYieldHasil), 2)
            : null;

        return [
            'total_assigned_bahan_kg' => $totalAssignedBahan,
            'total_yield_hasil_kg' => $totalYieldHasil,
            'assigned_percentage' => $assignedPct,
            'yield_percentage' => $yieldPct,
            'total_rupiah' => $totalRupiah,
        ];
    }

    /**
     * BORONGAN MONTHLY WORKER SUMMARY PARITY (Rows 17..21):
     * - Row 17: Total Rm (`SUM`), Total Hasil (`SUM`), Total Gross Wage (`SUM`), Average Yield (`D17/C17%`)
     * - Row 18: Pendingan (`pending_wage`)
     * - Row 19 (TOTAL): `total_payable_wage = total_gross_wage + pending_wage`
     * - Row 20 (Paid): `paid_wage`
     * - Row 21 (Selisih): `difference_wage = total_payable_wage - paid_wage`
     *
     * @param iterable<int, object> $workerItems
     */
    public function evaluateBoronganSummary(
        iterable $workerItems,
        int|float|string|null $pendingWage,
        int|float|string|null $paidWage
    ): array {
        $rmList = [];
        $hasilList = [];
        $wageList = [];

        foreach ($workerItems as $item) {
            $rmList[] = $item->raw_material_kg;
            $hasilList[] = $item->fillet_yield_kg;
            $wageList[] = $item->wage_rupiah;
        }

        $totalRm = DecimalMath::sumNonNull($rmList, 2);
        $totalHasil = DecimalMath::sumNonNull($hasilList, 2);
        $totalGrossWage = DecimalMath::sumNonNull($wageList, 2);

        $avgYieldPct = null;
        if ($totalHasil !== null && $totalRm !== null && DecimalMath::comp($totalRm, '0') > 0) {
            $ratio = DecimalMath::div($totalHasil, $totalRm);
            $avgYieldPct = $ratio !== null ? DecimalMath::round(DecimalMath::mul($ratio, '100'), 2) : null;
        }

        $pendingNorm = DecimalMath::normalize($pendingWage);
        $paidNorm = DecimalMath::normalize($paidWage);

        // E19 = E17 + E18 (null if neither total_gross_wage nor pending_wage has been entered)
        $totalPayable = ($totalGrossWage !== null || $pendingNorm !== null)
            ? DecimalMath::round(DecimalMath::add($totalGrossWage ?? '0', $pendingNorm ?? '0'), 2)
            : null;

        // E21 = E19 - E20 (null if both E19 and E20 are blank)
        $difference = ($totalPayable !== null || $paidNorm !== null)
            ? DecimalMath::round(DecimalMath::sub($totalPayable ?? '0', $paidNorm ?? '0'), 2)
            : null;

        return [
            'total_rm_kg' => $totalRm,
            'total_hasil_kg' => $totalHasil,
            'total_gross_wage' => $totalGrossWage,
            'average_yield_percentage' => $avgYieldPct,
            'total_payable_wage' => $totalPayable,
            'difference_wage' => $difference,
        ];
    }

    /**
     * PAYROLL EMPLOYEE ROW PARITY (`Payroll` sheet rows 2..29):
     * - J_i = ((SUM(C_i:H_i) - I_i))
     * - L_2,L_3 (staf) = J_i + staff_allowance (`+300000+200000`)
     * - L_i (operasional) = C_i / calendar_days (`=C6/31`)
     * - M_i = J_i / calendar_days (`=J6/31`)
     * - N_i = (J_i + daily_allowance_constant) / calendar_days (`=(J6+250000)/31`)
     * - Q_i = C_i - P_i (`salary_variance = base_salary - reference_base_salary`)
     * - R_i = C_i / work_days (`=C6/26`)
     * - S_i = J_i / work_days (`=J6/26`)
     *
     * Strict blank-vs-zero semantics:
     * Calculated fields remain `null` when required inputs are incomplete!
     */
    public function evaluatePayrollRecord(array $inputs, int $calendarDays, int $workDays): array
    {
        $c = DecimalMath::normalize($inputs['base_salary'] ?? null);
        $d = DecimalMath::normalize($inputs['bonus'] ?? null);
        $e = DecimalMath::normalize($inputs['duty_bongkar'] ?? null);
        $f = DecimalMath::normalize($inputs['duty_muat'] ?? null);
        $g = DecimalMath::normalize($inputs['duty_lembur'] ?? null);
        $h = DecimalMath::normalize($inputs['duty_overtime'] ?? null);
        $i = DecimalMath::normalize($inputs['absence_deduction'] ?? null);
        $p = DecimalMath::normalize($inputs['reference_base_salary'] ?? null);
        $staffAllowance = DecimalMath::normalize($inputs['staff_allowance'] ?? null);
        $dailyFactor = DecimalMath::normalize($inputs['daily_allowance_factor'] ?? null);
        $group = (string) ($inputs['employee_group'] ?? 'operasional');

        $hasAnyEarningsOrDeduction = ($c !== null || $d !== null || $e !== null || $f !== null || $g !== null || $h !== null || $i !== null);

        $grossSalary = null;
        if ($c !== null || $d !== null || $e !== null || $f !== null || $g !== null || $h !== null) {
            $grossSalary = DecimalMath::sumNonNull([$c, $d, $e, $f, $g, $h], 2);
        }

        // J_i = ((SUM(C_i:H_i) - I_i))
        $netSalary = null;
        if ($hasAnyEarningsOrDeduction) {
            $sumCH = DecimalMath::sumNonNull([$c, $d, $e, $f, $g, $h], 2) ?? '0';
            $netSalary = DecimalMath::round(DecimalMath::sub($sumCH, $i ?? '0'), 2);
        }

        // Q_i = C_i - P_i (only calculated when both C and P are present!)
        $salaryVariance = ($c !== null && $p !== null)
            ? DecimalMath::round(DecimalMath::sub($c, $p), 2)
            : null;

        // Staf allowance addition (Excel L2/L3: =J + 300000 + 200000)
        $staffTotalSalary = null;
        if ($group === 'staf' && $netSalary !== null) {
            $staffTotalSalary = DecimalMath::round(DecimalMath::add($netSalary, $staffAllowance ?? '0'), 2);
        }

        // Daily prorations (/calendar_days and /work_days)
        $ratePerCalDay = ($c !== null && $calendarDays > 0)
            ? DecimalMath::round(DecimalMath::div($c, $calendarDays) ?? '0', 2)
            : null;

        $ratePerCalDayNet = ($netSalary !== null && $calendarDays > 0)
            ? DecimalMath::round(DecimalMath::div($netSalary, $calendarDays) ?? '0', 2)
            : null;

        // N_i = (J_i + 250000) / calendar_days (only when netSalary is available!)
        $adjustedDailyRate = ($netSalary !== null && $calendarDays > 0)
            ? DecimalMath::round(
                DecimalMath::div(DecimalMath::add($netSalary, $dailyFactor ?? '0'), $calendarDays) ?? '0',
                2
            )
            : null;

        $ratePerWorkDay = ($c !== null && $workDays > 0)
            ? DecimalMath::round(DecimalMath::div($c, $workDays) ?? '0', 2)
            : null;

        $ratePerWorkDayNet = ($netSalary !== null && $workDays > 0)
            ? DecimalMath::round(DecimalMath::div($netSalary, $workDays) ?? '0', 2)
            : null;

        return [
            'salary_variance' => $salaryVariance,
            'gross_salary' => $grossSalary,
            'net_salary' => $netSalary,
            'staff_total_salary' => $staffTotalSalary,
            'rate_per_calendar_day' => $ratePerCalDay,
            'rate_per_calendar_day_net' => $ratePerCalDayNet,
            'adjusted_daily_rate' => $adjustedDailyRate,
            'rate_per_work_day' => $ratePerWorkDay,
            'rate_per_work_day_net' => $ratePerWorkDayNet,
        ];
    }

    /**
     * PAYROLL PERIOD MASTER SUMMARY & RECONCILIATION (`Payroll` rows 30..40):
     * - Row 30: C30..J30, P30, Q30
     * - J32 = J31 - J30 (payroll budget variance)
     * - F37 = SUM(F34:F36) (borongan paid wages linked from `Borongan!E20, J20, O20`)
     * - F39 = F38 - F37 (trimming budget variance)
     * - J38 = J30 + F37 (combined overall payroll)
     * - J39 = F38 + J31 (combined budget target)
     * - J40 = J39 - J38 (overall company variance)
     *
     * @param iterable<int, object> $payrollRecords
     * @param iterable<int, object> $boronganSummaries
     */
    public function evaluatePayrollPeriodTotals(
        PayrollPeriod $period,
        iterable $payrollRecords,
        iterable $boronganSummaries
    ): array {
        $baseSalaries = [];
        $bonuses = [];
        $bongkars = [];
        $muats = [];
        $lemburs = [];
        $overtimes = [];
        $absensis = [];
        $netSalaries = [];
        $refBases = [];
        $variances = [];

        foreach ($payrollRecords as $rec) {
            $baseSalaries[] = $rec->base_salary;
            $bonuses[] = $rec->bonus;
            $bongkars[] = $rec->duty_bongkar;
            $muats[] = $rec->duty_muat;
            $lemburs[] = $rec->duty_lembur;
            $overtimes[] = $rec->duty_overtime;
            $absensis[] = $rec->absence_deduction;
            $netSalaries[] = $rec->net_salary;
            $refBases[] = $rec->reference_base_salary;
            $variances[] = $rec->salary_variance;
        }

        $totalBaseSalary = DecimalMath::sumNonNull($baseSalaries, 2);
        $totalBonus = DecimalMath::sumNonNull($bonuses, 2);
        $totalBongkar = DecimalMath::sumNonNull($bongkars, 2);
        $totalMuat = DecimalMath::sumNonNull($muats, 2);
        $totalLembur = DecimalMath::sumNonNull($lemburs, 2);
        $totalOvertime = DecimalMath::sumNonNull($overtimes, 2);
        $totalAbsensi = DecimalMath::sumNonNull($absensis, 2);
        $totalNetPayroll = DecimalMath::sumNonNull($netSalaries, 2); // J30
        $totalRefBase = DecimalMath::sumNonNull($refBases, 2);       // P30
        $totalSalaryVariance = DecimalMath::sumNonNull($variances, 2); // Q30

        $payrollBudget = DecimalMath::normalize($period->payroll_target_budget); // J31
        $trimmingBudget = DecimalMath::normalize($period->trimming_target_budget); // F38

        // J32 = J31 - J30
        $payrollBudgetVariance = ($payrollBudget !== null && $totalNetPayroll !== null)
            ? DecimalMath::round(DecimalMath::sub($payrollBudget, $totalNetPayroll), 2)
            : null;

        // Borongan trimming links (F34..F36 = Borongan Paid, F37 = SUM)
        $trimmingPaidList = [];
        foreach ($boronganSummaries as $summary) {
            $trimmingPaidList[] = $summary->paid_wage;
        }
        $totalTrimmingPaid = DecimalMath::sumNonNull($trimmingPaidList, 2); // F37

        // F39 = F38 - F37
        $trimmingBudgetVariance = ($trimmingBudget !== null && $totalTrimmingPaid !== null)
            ? DecimalMath::round(DecimalMath::sub($trimmingBudget, $totalTrimmingPaid), 2)
            : null;

        // J38 = J30 + F37 (evaluates when at least one of regular payroll or trimming is present)
        $overallPayrollTotal = ($totalNetPayroll !== null || $totalTrimmingPaid !== null)
            ? DecimalMath::round(DecimalMath::add($totalNetPayroll ?? '0', $totalTrimmingPaid ?? '0'), 2)
            : null;

        // J39 = F38 + J31
        $overallBudgetTarget = ($payrollBudget !== null && $trimmingBudget !== null)
            ? DecimalMath::round(DecimalMath::add($trimmingBudget, $payrollBudget), 2)
            : null;

        // J40 = J39 - J38
        $overallBudgetVariance = ($overallBudgetTarget !== null && $overallPayrollTotal !== null)
            ? DecimalMath::round(DecimalMath::sub($overallBudgetTarget, $overallPayrollTotal), 2)
            : null;

        return [
            'regular_totals' => [
                'C30_base_salary' => $totalBaseSalary,
                'D30_bonus' => $totalBonus,
                'E30_bongkar' => $totalBongkar,
                'F30_muat' => $totalMuat,
                'G30_lembur' => $totalLembur,
                'H30_overtime' => $totalOvertime,
                'I30_absensi' => $totalAbsensi,
                'J30_net_payroll' => $totalNetPayroll,
                'P30_reference_base' => $totalRefBase,
                'Q30_salary_variance' => $totalSalaryVariance,
            ],
            'payroll_budget_target' => $payrollBudget !== null ? DecimalMath::round($payrollBudget, 2) : null,
            'payroll_budget_variance' => $payrollBudgetVariance,
            'total_trimming_paid' => $totalTrimmingPaid,
            'trimming_budget_target' => $trimmingBudget !== null ? DecimalMath::round($trimmingBudget, 2) : null,
            'trimming_budget_variance' => $trimmingBudgetVariance,
            'overall_payroll_total' => $overallPayrollTotal,
            'overall_budget_target' => $overallBudgetTarget,
            'overall_budget_variance' => $overallBudgetVariance,
        ];
    }

    /**
     * THR WORKSHEET PARITY (`THR` E26 = SUM(E2:E25)):
     * Individual row `thr_amount` is an explicit input (no invented formula).
     * Returns `null` when no employee THR amount has been filled yet.
     *
     * @param iterable<int, object> $thrRecords
     */
    public function evaluateTotalThr(iterable $thrRecords): ?string
    {
        $amounts = [];
        foreach ($thrRecords as $record) {
            $amounts[] = $record->thr_amount;
        }

        return DecimalMath::sumNonNull($amounts, 2);
    }
}
