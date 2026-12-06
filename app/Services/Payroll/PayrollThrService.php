<?php

namespace App\Services\Payroll;

use App\Models\PayrollAuditLog;
use App\Models\PayrollPeriod;
use App\Models\PayrollRecord;
use App\Models\PayrollThrRecord;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Manages the THR worksheet (Tunjangan Hari Raya).
 *
 * Preserves exact reference workbook behavior: employee THR amounts (`E2:E25`)
 * are explicit stored inputs (no invented eligibility/pro-rata formula),
 * while Total THR (`E26`) equals SUM(thr_amount).
 */
class PayrollThrService
{
    public function __construct(
        private PayrollFormulaParityEngine $engine
    ) {
    }

    public function getWorksheetData(PayrollPeriod $period): array
    {
        $records = $period->thrRecords()
            ->with('employee')
            ->orderBy('row_order')
            ->get();

        return [
            'period_id' => $period->id,
            'records' => $records,
            'E26_total_thr' => $this->engine->evaluateTotalThr($records),
        ];
    }

    public function updateThrRecord(PayrollThrRecord $record, array $data): PayrollThrRecord
    {
        $period = $record->period()->with('operationalYear')->firstOrFail();
        if ($period->isLocked()) {
            throw new InvalidArgumentException('Periode payroll telah dikunci atau diarsipkan sehingga tidak dapat diubah.');
        }

        return DB::transaction(function () use ($record, $period, $data) {
            $old = $record->only(['base_salary', 'service_months', 'thr_amount', 'payment_status', 'notes']);

            if (array_key_exists('base_salary', $data)) {
                $val = $data['base_salary'];
                $record->base_salary = ($val === null || $val === '') ? null : DecimalMath::round($val, 2);
            }
            if (array_key_exists('service_months', $data)) {
                $val = $data['service_months'];
                $record->service_months = ($val === null || $val === '') ? null : max(0, (int) $val);
            }
            if (array_key_exists('month_note', $data)) {
                $val = $data['month_note'];
                $record->month_note = ($val === null || $val === '') ? null : (string) $val;
                if ($val !== null && $val !== '' && is_numeric($val)) {
                    $record->service_months = max(0, (int) $val);
                }
            }
            if (array_key_exists('thr_amount', $data)) {
                $val = $data['thr_amount'];
                $record->thr_amount = ($val === null || $val === '') ? null : DecimalMath::round($val, 2);
            }
            if (array_key_exists('payment_status', $data)) {
                $status = (string) $data['payment_status'];
                if (!in_array($status, [PayrollRecord::PAYMENT_UNPAID, PayrollRecord::PAYMENT_PENDING, PayrollRecord::PAYMENT_PAID], true)) {
                    throw new InvalidArgumentException("Status pembayaran THR tidak valid: {$status}");
                }
                $record->payment_status = $status;
                $record->paid_at = $status === PayrollRecord::PAYMENT_PAID ? ($record->paid_at ?? now()) : null;
            }
            if (array_key_exists('payment_method', $data)) {
                $record->payment_method = $data['payment_method'];
            }
            if (array_key_exists('payment_reference', $data)) {
                $record->payment_reference = $data['payment_reference'];
            }
            if (array_key_exists('notes', $data)) {
                $record->notes = $data['notes'];
            }

            $record->save();

            PayrollAuditLog::record(
                $period->id,
                'thr_record_updated',
                PayrollThrRecord::class,
                $record->id,
                "Pembaruan data THR karyawan #{$record->employee_id}.",
                $old,
                $record->only(['base_salary', 'service_months', 'thr_amount', 'payment_status'])
            );

            ActivityLogger::logPayrollAction(
                'payroll_thr_record_updated',
                "Data THR karyawan #{$record->employee_id} diperbarui.",
                $record,
                ['period_id' => $period->id, 'employee_id' => $record->employee_id, 'changed_fields' => array_keys($data)]
            );

            return $record->fresh('employee');
        });
    }
}
