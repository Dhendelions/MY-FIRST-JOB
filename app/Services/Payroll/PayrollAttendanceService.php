<?php

namespace App\Services\Payroll;

use App\Models\PayrollAttendance;
use App\Models\PayrollAttendanceDay;
use App\Models\PayrollAuditLog;
use App\Models\PayrollPeriod;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Manages the Absensi worksheet: daily cycle activities (Bongkar, Muat, Lembur, Overtime, Absen),
 * category totals, net productivity, and sync into Payroll calculations.
 */
class PayrollAttendanceService
{
    public function __construct(
        private PayrollFormulaParityEngine $engine,
        private PayrollCalculationService $payrollCalculationService
    ) {
    }

    /**
     * Load Absensi worksheet with eager-loaded employee & ordered daily logs (zero N+1).
     */
    public function getWorksheetData(PayrollPeriod $period): array
    {
        $attendances = $period->attendances()
            ->with(['employee', 'days'])
            ->orderBy('row_order')
            ->get();

        $totals = [
            'FB27_total_bongkar' => $this->sumNullableColumn($attendances, 'total_bongkar'),
            'FC27_total_muat' => $this->sumNullableColumn($attendances, 'total_muat'),
            'FD27_total_lembur' => $this->sumNullableColumn($attendances, 'total_lembur'),
            'FE27_total_overtime' => $this->sumNullableColumn($attendances, 'total_overtime'),
            'FF27_total_absen' => $this->sumNullableColumn($attendances, 'total_absen'),
            'FG27_total_net_productivity' => $this->sumNullableColumn($attendances, 'net_productivity'),
        ];

        return [
            'period_id' => $period->id,
            'cut_off_start_date' => $period->cut_off_start_date?->toDateString(),
            'cut_off_end_date' => $period->cut_off_end_date?->toDateString(),
            'calendar_days' => $period->calendar_days,
            'cycle_dates' => $period->worksheet_configs['absensi']['cycle_dates'] ?? [],
            'attendances' => $attendances,
            'summary_totals' => $totals,
            'external_dependency' => [
                'formula' => '=FI{row}+[1]Absensi!FK{row}',
                'missing_workbook' => 'April Payrol.xlsx',
                'status' => 'unresolved_unless_explicit_prior_balance_supplied',
            ],
        ];
    }

    /**
     * Update a single day's attendance metrics for an employee, recalculate monthly totals,
     * and propagate updated duty/absence figures into PayrollRecord inside one transaction.
     *
     * @param array<string, int|null> $metrics Keys: bongkar, muat, lembur, overtime, absen
     */
    public function updateDay(PayrollAttendance $attendance, int $dayNumber, array $metrics): PayrollAttendance
    {
        $period = $attendance->period()->with('operationalYear')->firstOrFail();
        $this->assertEditable($period);

        return DB::transaction(function () use ($attendance, $period, $dayNumber, $metrics) {
            /** @var PayrollAttendanceDay|null $day */
            $day = $attendance->days()->where('day_number', $dayNumber)->first();
            if (!$day) {
                throw new InvalidArgumentException("Hari siklus {$dayNumber} tidak ditemukan untuk periode ini.");
            }

            $old = $day->only(['bongkar', 'muat', 'lembur', 'overtime', 'absen']);
            foreach (['bongkar', 'muat', 'lembur', 'overtime', 'absen'] as $field) {
                if (array_key_exists($field, $metrics)) {
                    $val = $metrics[$field];
                    $day->{$field} = ($val === null || $val === '') ? null : max(0, (int) $val);
                }
            }
            $day->save();

            $attendance->load('days');
            $attendance->recalculateTotals();
            $this->payrollCalculationService->recalculatePeriod($period);

            PayrollAuditLog::record(
                $period->id,
                'attendance_day_updated',
                PayrollAttendanceDay::class,
                $day->id,
                "Pembaruan absensi harian (hari ke-{$dayNumber}) untuk karyawan #{$attendance->employee_id}.",
                $old,
                $day->only(['bongkar', 'muat', 'lembur', 'overtime', 'absen'])
            );

            return $attendance->fresh(['days', 'employee']);
        });
    }

    /**
     * Bulk update multiple days for an attendance row cleanly in one transaction.
     *
     * @param array<int, array<string, int|null>> $daysByNumber [day_number => ['bongkar' => ..., ...]]
     */
    public function bulkUpdateDays(PayrollAttendance $attendance, array $daysByNumber): PayrollAttendance
    {
        $period = $attendance->period()->with('operationalYear')->firstOrFail();
        $this->assertEditable($period);

        return DB::transaction(function () use ($attendance, $period, $daysByNumber) {
            $days = $attendance->days()->whereIn('day_number', array_keys($daysByNumber))->get()->keyBy('day_number');

            foreach ($daysByNumber as $dayNumber => $metrics) {
                if (!isset($days[$dayNumber])) {
                    throw new InvalidArgumentException("Hari siklus {$dayNumber} tidak valid untuk periode ini.");
                }
                $day = $days[$dayNumber];
                foreach (['bongkar', 'muat', 'lembur', 'overtime', 'absen'] as $field) {
                    if (array_key_exists($field, $metrics)) {
                        $val = $metrics[$field];
                        $day->{$field} = ($val === null || $val === '') ? null : max(0, (int) $val);
                    }
                }
                $day->save();
            }

            $attendance->load('days');
            $attendance->recalculateTotals();
            $this->payrollCalculationService->recalculatePeriod($period);

            PayrollAuditLog::record(
                $period->id,
                'attendance_bulk_updated',
                PayrollAttendance::class,
                $attendance->id,
                "Pembaruan massal absensi untuk karyawan #{$attendance->employee_id}.",
                null,
                ['updated_days' => array_keys($daysByNumber)]
            );

            return $attendance->fresh(['days', 'employee']);
        });
    }

    /**
     * Explicitly set the prior accumulated absence balance (for FJ = FI + prior_fk)
     * when provided/confirmed by the Owner rather than inventing external links.
     */
    public function setPreviousAccumulatedAbsen(PayrollAttendance $attendance, ?int $previousAbsen): PayrollAttendance
    {
        $period = $attendance->period()->with('operationalYear')->firstOrFail();
        $this->assertEditable($period);

        return DB::transaction(function () use ($attendance, $period, $previousAbsen) {
            $oldVal = $attendance->previous_accumulated_absen;
            $attendance->previous_accumulated_absen = $previousAbsen === null ? null : max(0, $previousAbsen);
            $attendance->load('days');
            $attendance->recalculateTotals();

            PayrollAuditLog::record(
                $period->id,
                'attendance_prior_absen_updated',
                PayrollAttendance::class,
                $attendance->id,
                "Penetapan saldo akumulasi absen sebelumnya untuk karyawan #{$attendance->employee_id}.",
                ['previous_accumulated_absen' => $oldVal],
                ['previous_accumulated_absen' => $attendance->previous_accumulated_absen]
            );

            return $attendance->fresh(['days', 'employee']);
        });
    }

    private function sumNullableColumn(iterable $rows, string $field): ?int
    {
        $hasAny = false;
        $sum = 0;
        foreach ($rows as $row) {
            $val = $row->{$field};
            if ($val !== null) {
                $hasAny = true;
                $sum += (int) $val;
            }
        }

        return $hasAny ? $sum : null;
    }

    private function assertEditable(PayrollPeriod $period): void
    {
        if ($period->isLocked()) {
            throw new InvalidArgumentException('Periode payroll telah dikunci atau diarsipkan sehingga tidak dapat diubah.');
        }
    }
}
