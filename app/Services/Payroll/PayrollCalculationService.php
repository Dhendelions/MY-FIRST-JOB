<?php

namespace App\Services\Payroll;

use App\Models\PayrollAttendance;
use App\Models\PayrollAuditLog;
use App\Models\PayrollPeriod;
use App\Models\PayrollRecord;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Centralized Payroll Calculation Service.
 *
 * Orchestrates cross-sheet calculation synchronization:
 * Absensi -> Payroll, Borongan -> Payroll, Prorations (/calendar_days & /work_days),
 * Budget Variances, and Payment Status updates inside atomic transactions.
 */
class PayrollCalculationService
{
    public function __construct(
        private PayrollFormulaParityEngine $engine
    ) {
    }

    /**
     * Recalculate every employee PayrollRecord in a period and return the complete
     * master summary matching `Payroll` rows 2..40.
     * Uses batched queries (zero N+1).
     */
    public function recalculatePeriod(PayrollPeriod $period): array
    {
        return DB::transaction(function () use ($period) {
            $period->loadMissing('operationalYear');

            $records = $period->records()->with('employee')->orderBy('row_order')->get();
            $attendancesByEmployee = $period->attendances()
                ->get()
                ->keyBy('employee_id');
            $boronganSummaries = $period->boronganSummaries()->get();

            $calendarDays = max(1, (int) ($period->calendar_days ?: 31));
            $workDays = max(1, (int) ($period->work_days ?: 26));

            foreach ($records as $record) {
                /** @var PayrollAttendance|null $att */
                $att = $attendancesByEmployee->get($record->employee_id);
                if ($att) {
                    $record->duty_bongkar = $att->total_bongkar !== null ? DecimalMath::round($att->total_bongkar, 2) : null;
                    $record->duty_muat = $att->total_muat !== null ? DecimalMath::round($att->total_muat, 2) : null;
                    $record->duty_lembur = $att->total_lembur !== null ? DecimalMath::round($att->total_lembur, 2) : null;
                    $record->duty_overtime = $att->total_overtime !== null ? DecimalMath::round($att->total_overtime, 2) : null;
                    $record->absence_deduction = $att->total_absen !== null ? DecimalMath::round($att->total_absen, 2) : null;
                }

                $this->applyParityToRecord($record, $period, $calendarDays, $workDays);
                $record->save();
            }

            $totals = $this->engine->evaluatePayrollPeriodTotals($period, $records, $boronganSummaries);
            $externalState = $this->engine->evaluateExternalDependencyState($period);

            return [
                'period_id' => $period->id,
                'status' => $period->status,
                'calendar_days' => $calendarDays,
                'work_days' => $workDays,
                'records' => $records,
                'borongan_summaries' => $boronganSummaries,
                'totals' => $totals,
                'external_dependency_status' => $externalState,
            ];
        });
    }

    /**
     * Read full Payroll worksheet view payload without mutating locked periods.
     */
    public function getWorksheetData(PayrollPeriod $period): array
    {
        $period->loadMissing('operationalYear', 'monthlyWorkspace');
        $records = $period->records()->with('employee')->orderBy('row_order')->get();
        $boronganSummaries = $period->boronganSummaries()->with('employee')->get();

        return [
            'period_id' => $period->id,
            'status' => $period->status,
            'calendar_days' => (int) $period->calendar_days,
            'work_days' => (int) $period->work_days,
            'daily_allowance_constant' => $period->daily_allowance_constant,
            'staff_allowance_constant' => $period->staff_allowance_constant,
            'payroll_target_budget' => $period->payroll_target_budget,
            'trimming_target_budget' => $period->trimming_target_budget,
            'records' => $records,
            'borongan_summaries' => $boronganSummaries,
            'totals' => $this->engine->evaluatePayrollPeriodTotals($period, $records, $boronganSummaries),
            'external_dependency_status' => $this->engine->evaluateExternalDependencyState($period),
        ];
    }

    /**
     * Update editable compensation inputs on a single PayrollRecord (Salary, Reference Base,
     * Bonus, Staff Allowance, Daily Allowance Factor, Employee Group) and recalculate backend parity.
     */
    public function updatePayrollInputs(PayrollRecord $record, array $inputs): PayrollRecord
    {
        $period = $record->period()->with('operationalYear')->firstOrFail();
        $this->assertEditable($period);

        return DB::transaction(function () use ($record, $period, $inputs) {
            $old = $record->only([
                'base_salary', 'reference_base_salary', 'bonus', 'staff_allowance',
                'daily_allowance_factor', 'allowances_total', 'employee_group', 'notes',
            ]);

            $decimalFields = [
                'base_salary',
                'reference_base_salary',
                'bonus',
                'staff_allowance',
                'daily_allowance_factor',
                'allowances_total',
            ];

            foreach ($decimalFields as $field) {
                if (array_key_exists($field, $inputs)) {
                    $val = $inputs[$field];
                    $record->{$field} = ($val === null || $val === '') ? null : DecimalMath::round($val, 2);
                }
            }

            if (array_key_exists('employee_group', $inputs) && in_array($inputs['employee_group'], ['staf', 'operasional'], true)) {
                $record->employee_group = $inputs['employee_group'];
            }

            if (array_key_exists('notes', $inputs)) {
                $record->notes = $inputs['notes'];
            }
            if (array_key_exists('month_note', $inputs)) {
                $record->month_note = $inputs['month_note'] === '' ? null : (string) $inputs['month_note'];
            }
            if (array_key_exists('absensi_note', $inputs)) {
                $record->absensi_note = $inputs['absensi_note'] === '' ? null : (string) $inputs['absensi_note'];
            }

            // Re-sync attendance totals if an attendance row exists for this employee
            $att = PayrollAttendance::where('payroll_period_id', $period->id)
                ->where('employee_id', $record->employee_id)
                ->first();
            if ($att) {
                $record->duty_bongkar = $att->total_bongkar !== null ? DecimalMath::round($att->total_bongkar, 2) : null;
                $record->duty_muat = $att->total_muat !== null ? DecimalMath::round($att->total_muat, 2) : null;
                $record->duty_lembur = $att->total_lembur !== null ? DecimalMath::round($att->total_lembur, 2) : null;
                $record->duty_overtime = $att->total_overtime !== null ? DecimalMath::round($att->total_overtime, 2) : null;
                $record->absence_deduction = $att->total_absen !== null ? DecimalMath::round($att->total_absen, 2) : null;
            }

            $calendarDays = max(1, (int) ($period->calendar_days ?: 31));
            $workDays = max(1, (int) ($period->work_days ?: 26));
            $this->applyParityToRecord($record, $period, $calendarDays, $workDays);
            $record->save();

            PayrollAuditLog::record(
                $period->id,
                'payroll_record_updated',
                PayrollRecord::class,
                $record->id,
                "Pembaruan komponen gaji karyawan #{$record->employee_id}.",
                $old,
                $record->only(['base_salary', 'reference_base_salary', 'bonus', 'net_salary', 'salary_variance'])
            );

            ActivityLogger::logPayrollAction(
                'payroll_record_updated',
                "Komponen payroll karyawan #{$record->employee_id} diperbarui.",
                $record,
                ['period_id' => $period->id, 'employee_id' => $record->employee_id, 'changed_fields' => array_keys($inputs)]
            );

            return $record->fresh('employee');
        });
    }

    public function updatePaymentStatus(PayrollRecord $record, string $status, ?string $method = null, ?string $reference = null): PayrollRecord
    {
        if (!in_array($status, [PayrollRecord::PAYMENT_UNPAID, PayrollRecord::PAYMENT_PENDING, PayrollRecord::PAYMENT_PAID], true)) {
            throw new InvalidArgumentException("Status pembayaran tidak valid: {$status}");
        }

        $period = $record->period()->with('operationalYear')->firstOrFail();
        $this->assertEditable($period);

        return DB::transaction(function () use ($record, $period, $status, $method, $reference) {
            $oldStatus = $record->payment_status;
            $record->payment_status = $status;
            $record->payment_method = $method ?? $record->payment_method;
            $record->payment_reference = $reference ?? $record->payment_reference;
            $record->paid_at = $status === PayrollRecord::PAYMENT_PAID ? ($record->paid_at ?? now()) : null;
            $record->save();

            PayrollAuditLog::record(
                $period->id,
                'payroll_payment_status_updated',
                PayrollRecord::class,
                $record->id,
                "Status pembayaran gaji karyawan #{$record->employee_id} diubah dari {$oldStatus} menjadi {$status}.",
                ['payment_status' => $oldStatus],
                ['payment_status' => $status, 'payment_method' => $record->payment_method, 'payment_reference' => $record->payment_reference]
            );

            ActivityLogger::logPayrollAction(
                'payroll_payment_status_updated',
                "Status pembayaran gaji karyawan #{$record->employee_id} diubah menjadi {$status}.",
                $record,
                ['period_id' => $period->id, 'employee_id' => $record->employee_id, 'payment_status' => $status]
            );

            return $record->fresh('employee');
        });
    }

    private function applyParityToRecord(
        PayrollRecord $record,
        PayrollPeriod $period,
        int $calendarDays,
        int $workDays
    ): void {
        $evaluated = $this->engine->evaluatePayrollRecord([
            'employee_group' => $record->employee_group,
            'base_salary' => $record->base_salary,
            'reference_base_salary' => $record->reference_base_salary,
            'bonus' => $record->bonus,
            'duty_bongkar' => $record->duty_bongkar,
            'duty_muat' => $record->duty_muat,
            'duty_lembur' => $record->duty_lembur,
            'duty_overtime' => $record->duty_overtime,
            'absence_deduction' => $record->absence_deduction,
            'staff_allowance' => $record->staff_allowance ?? $period->staff_allowance_constant,
            'daily_allowance_factor' => $record->daily_allowance_factor ?? $period->daily_allowance_constant,
        ], $calendarDays, $workDays);

        $record->salary_variance = $evaluated['salary_variance'];
        $record->gross_salary = $evaluated['gross_salary'];
        $record->net_salary = $evaluated['net_salary'];
        $record->staff_total_salary = $evaluated['staff_total_salary'];
        $record->rate_per_calendar_day = $evaluated['rate_per_calendar_day'];
        $record->rate_per_calendar_day_net = $evaluated['rate_per_calendar_day_net'];
        $record->rate_per_work_day = $evaluated['rate_per_work_day'];
        $record->rate_per_work_day_net = $evaluated['rate_per_work_day_net'];
        $record->adjusted_daily_rate = $evaluated['adjusted_daily_rate'];
    }

    private function assertEditable(PayrollPeriod $period): void
    {
        if ($period->isLocked()) {
            throw new InvalidArgumentException('Periode payroll telah dikunci atau diarsipkan sehingga tidak dapat diubah.');
        }
    }
}
