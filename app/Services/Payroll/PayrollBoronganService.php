<?php

namespace App\Services\Payroll;

use App\Models\PayrollAuditLog;
use App\Models\PayrollBoronganBatch;
use App\Models\PayrollBoronganItem;
use App\Models\PayrollBoronganSummary;
use App\Models\PayrollEmployee;
use App\Models\PayrollPeriod;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Manages the Borongan (piece-rate trimming) worksheet:
 * daily production batches, worker items (e.g. B Har, B Katri, Tika),
 * monthly summaries, Pendingan, Paid, Selisih, and sync into Payroll Trimming totals.
 */
class PayrollBoronganService
{
    public function __construct(
        private PayrollFormulaParityEngine $engine,
        private PayrollCalculationService $payrollCalculationService
    ) {
    }

    public function getWorksheetData(PayrollPeriod $period): array
    {
        $batches = $period->boronganBatches()
            ->with('items.employee')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $summaries = $period->boronganSummaries()
            ->with('employee')
            ->orderBy('id')
            ->get();

        $payableValues = $summaries->pluck('total_payable_wage')->all();
        $paidValues = $summaries->pluck('paid_wage')->all();

        // Excel V20 = E20 + J20 + O20
        $totalPaidAllWorkers = DecimalMath::sumNonNull($paidValues, 2);

        // Excel R19 = (E19 + J19 + O19) / worker_count (when any worker payable exists)
        $nonNullPayables = array_values(array_filter($payableValues, fn ($v) => $v !== null));
        $averagePayableAcrossWorkers = null;
        if ($nonNullPayables !== []) {
            $sumPayables = DecimalMath::sumNonNull($nonNullPayables, 2) ?? '0';
            $avgRaw = DecimalMath::div($sumPayables, count($nonNullPayables));
            $averagePayableAcrossWorkers = $avgRaw !== null ? DecimalMath::round($avgRaw, 2) : null;
        }

        // Excel V17 = SUM(V4:V16)
        $totalGrossBatchRupiah = DecimalMath::sumNonNull($batches->pluck('total_rupiah')->all(), 2);

        return [
            'period_id' => $period->id,
            'trimming_rate_per_kg' => $period->trimming_rate_per_kg,
            'trimming_target_budget' => $period->trimming_target_budget,
            'batches' => $batches,
            'summaries' => $summaries,
            'reconciliation' => [
                'V17_total_gross_rupiah' => $totalGrossBatchRupiah,
                'R19_average_worker_payable' => $averagePayableAcrossWorkers,
                'V20_total_paid_wage' => $totalPaidAllWorkers,
            ],
        ];
    }

    public function createBatch(PayrollPeriod $period, array $data): PayrollBoronganBatch
    {
        $period->loadMissing('operationalYear');
        $this->assertEditable($period);

        return DB::transaction(function () use ($period, $data) {
            $nextSort = ((int) $period->boronganBatches()->max('sort_order')) + 1;
            $rate = $data['rate_per_kg'] ?? $period->trimming_rate_per_kg;
            $rawMaterial = array_key_exists('raw_material_kg', $data) && $data['raw_material_kg'] !== null && $data['raw_material_kg'] !== ''
                ? DecimalMath::round($data['raw_material_kg'], 2)
                : null;

            $batch = PayrollBoronganBatch::create([
                'payroll_period_id' => $period->id,
                'date_label' => trim((string) $data['date_label']),
                'transaction_date' => $data['transaction_date'] ?? null,
                'raw_material_kg' => $rawMaterial,
                'total_assigned_bahan_kg' => null,
                'total_yield_hasil_kg' => null,
                'assigned_percentage' => null,
                'yield_percentage' => null,
                'rate_per_kg' => DecimalMath::round($rate, 2),
                'total_rupiah' => null,
                'sort_order' => (int) ($data['sort_order'] ?? $nextSort),
            ]);

            if (!empty($data['items']) && is_array($data['items'])) {
                foreach ($data['items'] as $itemData) {
                    $this->persistWorkerItem($period, $batch, $itemData);
                }
                $batch->load('items');
                $batch->recalculateTotals();
                $this->recalculateAllPeriodSummaries($period);
                $this->payrollCalculationService->recalculatePeriod($period);
            }

            PayrollAuditLog::record(
                $period->id,
                'borongan_batch_created',
                PayrollBoronganBatch::class,
                $batch->id,
                "Batch borongan '{$batch->date_label}' dibuat.",
                null,
                $batch->only(['date_label', 'raw_material_kg', 'rate_per_kg'])
            );

            return $batch->fresh(['items.employee']);
        });
    }

    public function updateBatch(PayrollBoronganBatch $batch, array $data): PayrollBoronganBatch
    {
        $period = $batch->period()->with('operationalYear')->firstOrFail();
        $this->assertEditable($period);

        return DB::transaction(function () use ($batch, $period, $data) {
            $old = $batch->only(['date_label', 'transaction_date', 'raw_material_kg', 'rate_per_kg', 'sort_order']);

            if (array_key_exists('date_label', $data)) {
                $batch->date_label = trim((string) $data['date_label']);
            }
            if (array_key_exists('transaction_date', $data)) {
                $batch->transaction_date = $data['transaction_date'];
            }
            if (array_key_exists('raw_material_kg', $data)) {
                $val = $data['raw_material_kg'];
                $batch->raw_material_kg = ($val === null || $val === '') ? null : DecimalMath::round($val, 2);
            }
            if (array_key_exists('rate_per_kg', $data) && $data['rate_per_kg'] !== null && $data['rate_per_kg'] !== '') {
                $batch->rate_per_kg = DecimalMath::round($data['rate_per_kg'], 2);
            }
            if (array_key_exists('sort_order', $data)) {
                $batch->sort_order = (int) $data['sort_order'];
            }

            $batch->save();

            // If batch rate changed, cascade rate recalculation to items that use batch rate
            $batch->load('items');
            foreach ($batch->items as $item) {
                $item->rate_per_kg = $batch->rate_per_kg;
                $eval = $this->engine->evaluateBoronganItem($item->raw_material_kg, $item->fillet_yield_kg, $item->rate_per_kg);
                $item->wage_rupiah = $eval['wage_rupiah'];
                $item->yield_percentage = $eval['yield_percentage'];
                $item->save();
            }

            $batch->recalculateTotals();
            $this->recalculateAllPeriodSummaries($period);
            $this->payrollCalculationService->recalculatePeriod($period);

            PayrollAuditLog::record(
                $period->id,
                'borongan_batch_updated',
                PayrollBoronganBatch::class,
                $batch->id,
                "Batch borongan '{$batch->date_label}' diperbarui.",
                $old,
                $batch->only(['date_label', 'transaction_date', 'raw_material_kg', 'rate_per_kg', 'sort_order'])
            );

            return $batch->fresh(['items.employee']);
        });
    }

    public function deleteBatch(PayrollBoronganBatch $batch): void
    {
        $period = $batch->period()->with('operationalYear')->firstOrFail();
        $this->assertEditable($period);

        DB::transaction(function () use ($batch, $period) {
            $batchLabel = $batch->date_label;
            $batchId = $batch->id;
            $batch->delete();

            $this->recalculateAllPeriodSummaries($period);
            $this->payrollCalculationService->recalculatePeriod($period);

            PayrollAuditLog::record(
                $period->id,
                'borongan_batch_deleted',
                PayrollBoronganBatch::class,
                $batchId,
                "Batch borongan '{$batchLabel}' dihapus."
            );
        });
    }

    public function upsertWorkerItem(PayrollBoronganBatch $batch, array $data): PayrollBoronganItem
    {
        $period = $batch->period()->with('operationalYear')->firstOrFail();
        $this->assertEditable($period);

        return DB::transaction(function () use ($period, $batch, $data) {
            $item = $this->persistWorkerItem($period, $batch, $data);

            $batch->load('items');
            $batch->recalculateTotals();

            $this->recalculateWorkerSummary($period, $item->worker_name, $item->employee_id);
            $this->payrollCalculationService->recalculatePeriod($period);

            PayrollAuditLog::record(
                $period->id,
                'borongan_item_upserted',
                PayrollBoronganItem::class,
                $item->id,
                "Input trimming '{$item->worker_name}' pada batch '{$batch->date_label}'.",
                null,
                $item->only(['worker_name', 'raw_material_kg', 'fillet_yield_kg', 'wage_rupiah', 'yield_percentage'])
            );

            return $item->fresh('employee');
        });
    }

    /**
     * Update Pendingan (Row 18), Paid (Row 20), and Payment Status for a trimming worker
     * inside a period, recalculating Total (Row 19), Selisih (Row 21), and syncing Payroll!F34..F37.
     */
    public function updateWorkerReconciliation(PayrollPeriod $period, string $workerName, array $data): PayrollBoronganSummary
    {
        $period->loadMissing('operationalYear');
        $this->assertEditable($period);

        $workerName = trim($workerName);
        if ($workerName === '') {
            throw new InvalidArgumentException('Nama pekerja borongan wajib diisi.');
        }

        return DB::transaction(function () use ($period, $workerName, $data) {
            $summary = PayrollBoronganSummary::firstOrCreate(
                [
                    'payroll_period_id' => $period->id,
                    'worker_name' => $workerName,
                ],
                [
                    'employee_id' => $data['employee_id'] ?? null,
                    'payment_status' => 'unpaid',
                ]
            );

            $old = $summary->only(['pending_wage', 'paid_wage', 'payment_status']);

            if (array_key_exists('pending_wage', $data)) {
                $val = $data['pending_wage'];
                $summary->pending_wage = ($val === null || $val === '') ? null : DecimalMath::round($val, 2);
            }
            if (array_key_exists('paid_wage', $data)) {
                $val = $data['paid_wage'];
                $summary->paid_wage = ($val === null || $val === '') ? null : DecimalMath::round($val, 2);
            }
            if (array_key_exists('payment_status', $data)) {
                $summary->payment_status = (string) $data['payment_status'];
                $summary->paid_at = $summary->payment_status === 'paid' ? ($summary->paid_at ?? now()) : null;
            }
            $summary->save();

            $summary = $this->recalculateWorkerSummary($period, $workerName, $summary->employee_id);
            $this->payrollCalculationService->recalculatePeriod($period);

            PayrollAuditLog::record(
                $period->id,
                'borongan_reconciliation_updated',
                PayrollBoronganSummary::class,
                $summary->id,
                "Rekonsiliasi pembayaran borongan untuk '{$workerName}'.",
                $old,
                $summary->only(['pending_wage', 'total_payable_wage', 'paid_wage', 'difference_wage', 'payment_status'])
            );

            return $summary->fresh('employee');
        });
    }

    private function persistWorkerItem(PayrollPeriod $period, PayrollBoronganBatch $batch, array $data): PayrollBoronganItem
    {
        $workerName = trim((string) ($data['worker_name'] ?? ''));
        $employeeId = isset($data['employee_id']) && $data['employee_id'] ? (int) $data['employee_id'] : null;

        if ($workerName === '' && $employeeId !== null) {
            $employee = PayrollEmployee::findOrFail($employeeId);
            $workerName = $employee->name;
        }

        if ($workerName === '') {
            throw new InvalidArgumentException('Nama pekerja atau employee_id borongan wajib diisi.');
        }

        $rm = array_key_exists('raw_material_kg', $data) && $data['raw_material_kg'] !== null && $data['raw_material_kg'] !== ''
            ? DecimalMath::round($data['raw_material_kg'], 2)
            : null;
        $hasil = array_key_exists('fillet_yield_kg', $data) && $data['fillet_yield_kg'] !== null && $data['fillet_yield_kg'] !== ''
            ? DecimalMath::round($data['fillet_yield_kg'], 2)
            : null;
        $rate = isset($data['rate_per_kg']) && $data['rate_per_kg'] !== null && $data['rate_per_kg'] !== ''
            ? DecimalMath::round($data['rate_per_kg'], 2)
            : ($batch->rate_per_kg ?? $period->trimming_rate_per_kg);

        $evaluated = $this->engine->evaluateBoronganItem($rm, $hasil, $rate);

        return PayrollBoronganItem::updateOrCreate(
            [
                'borongan_batch_id' => $batch->id,
                'worker_name' => $workerName,
            ],
            [
                'employee_id' => $employeeId,
                'raw_material_kg' => $rm,
                'fillet_yield_kg' => $hasil,
                'rate_per_kg' => $rate,
                'wage_rupiah' => $evaluated['wage_rupiah'],
                'average_kg' => array_key_exists('average_kg', $data) && $data['average_kg'] !== null && $data['average_kg'] !== ''
                    ? DecimalMath::round($data['average_kg'], 2)
                    : null,
                'yield_percentage' => $evaluated['yield_percentage'],
            ]
        );
    }

    private function recalculateWorkerSummary(PayrollPeriod $period, string $workerName, ?int $employeeId = null): PayrollBoronganSummary
    {
        $summary = PayrollBoronganSummary::firstOrCreate(
            [
                'payroll_period_id' => $period->id,
                'worker_name' => $workerName,
            ],
            [
                'employee_id' => $employeeId,
                'payment_status' => 'unpaid',
            ]
        );

        $batchIds = $period->boronganBatches()->pluck('id');
        $items = $batchIds->isEmpty()
            ? collect()
            : PayrollBoronganItem::whereIn('borongan_batch_id', $batchIds)
                ->where('worker_name', $workerName)
                ->get();

        $evaluated = $this->engine->evaluateBoronganSummary($items, $summary->pending_wage, $summary->paid_wage);

        if ($employeeId !== null && $summary->employee_id === null) {
            $summary->employee_id = $employeeId;
        }
        $summary->total_rm_kg = $evaluated['total_rm_kg'];
        $summary->total_hasil_kg = $evaluated['total_hasil_kg'];
        $summary->total_gross_wage = $evaluated['total_gross_wage'];
        $summary->average_yield_percentage = $evaluated['average_yield_percentage'];
        $summary->total_payable_wage = $evaluated['total_payable_wage'];
        $summary->difference_wage = $evaluated['difference_wage'];
        $summary->save();

        return $summary;
    }

    private function recalculateAllPeriodSummaries(PayrollPeriod $period): void
    {
        $batchIds = $period->boronganBatches()->pluck('id');
        $itemsByWorker = $batchIds->isEmpty()
            ? collect()
            : PayrollBoronganItem::whereIn('borongan_batch_id', $batchIds)->get()->groupBy('worker_name');

        $existingSummaries = $period->boronganSummaries()->get()->keyBy('worker_name');
        $workerNames = $existingSummaries->keys()->merge($itemsByWorker->keys())->unique();

        foreach ($workerNames as $workerName) {
            $summary = $existingSummaries->get($workerName) ?? PayrollBoronganSummary::create([
                'payroll_period_id' => $period->id,
                'worker_name' => $workerName,
                'employee_id' => $itemsByWorker->get($workerName)?->first()?->employee_id,
                'payment_status' => 'unpaid',
            ]);

            $items = $itemsByWorker->get($workerName, collect());
            $evaluated = $this->engine->evaluateBoronganSummary($items, $summary->pending_wage, $summary->paid_wage);

            $summary->total_rm_kg = $evaluated['total_rm_kg'];
            $summary->total_hasil_kg = $evaluated['total_hasil_kg'];
            $summary->total_gross_wage = $evaluated['total_gross_wage'];
            $summary->average_yield_percentage = $evaluated['average_yield_percentage'];
            $summary->total_payable_wage = $evaluated['total_payable_wage'];
            $summary->difference_wage = $evaluated['difference_wage'];
            $summary->save();
        }
    }

    private function assertEditable(PayrollPeriod $period): void
    {
        if ($period->isLocked()) {
            throw new InvalidArgumentException('Periode payroll telah dikunci atau diarsipkan sehingga tidak dapat diubah.');
        }
    }
}
