<?php

namespace App\Http\Controllers;

use App\Models\MonthlyWorkspace;
use App\Models\OperationalYear;
use App\Models\PayrollAttendance;
use App\Models\PayrollBoronganBatch;
use App\Models\PayrollEmployee;
use App\Models\PayrollPeriod;
use App\Models\PayrollRecord;
use App\Models\PayrollThrRecord;
use App\Services\ActivityLogger;
use App\Services\Payroll\PayrollAttendanceService;
use App\Services\Payroll\PayrollBoronganService;
use App\Services\Payroll\PayrollCalculationService;
use App\Services\Payroll\PayrollEmployeeService;
use App\Services\Payroll\PayrollFormulaParityEngine;
use App\Services\Payroll\PayrollThrService;
use App\Services\Payroll\PayrollXlsxExporter;
use App\Services\PayrollWorkspaceInitializer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Backend API / action contracts for the Owner-only Dadhen Mandiri Payroll module.
 */
class PayrollController extends Controller
{
    public function __construct(
        private PayrollEmployeeService $employeeService,
        private PayrollWorkspaceInitializer $workspaceInitializer,
        private PayrollAttendanceService $attendanceService,
        private PayrollBoronganService $boronganService,
        private PayrollCalculationService $calculationService,
        private PayrollThrService $thrService,
        private PayrollFormulaParityEngine $formulaEngine,
        private PayrollXlsxExporter $xlsxExporter
    ) {
    }

    /**
     * Render the dedicated Owner-only Payroll Workspace for a specific operational year & month.
     */
    public function workspace(Request $request, int $year, int $month, ?string $sheet = 'absensi'): View
    {
        $this->authorizeOwner($request);

        $opYear = OperationalYear::where('year', $year)->firstOrFail();
        $monthlyWorkspace = MonthlyWorkspace::with(['year', 'group'])
            ->where('year_id', $opYear->id)
            ->where('month', $month)
            ->firstOrFail();

        $period = $monthlyWorkspace->payrollPeriod
            ?? $this->workspaceInitializer->initializePeriod($monthlyWorkspace);

        if ($period->records()->count() === 0 && $period->attendances()->count() === 0) {
            $this->workspaceInitializer->ensureTemplateRosterForPeriod($period);
            $period->refresh();
        }

        $validTabs = ['absensi', 'borongan', 'payroll', 'thr'];
        $activeTab = strtolower((string) ($sheet ?: 'absensi'));
        if (!in_array($activeTab, $validTabs, true)) {
            $activeTab = 'absensi';
        }

        $group = $monthlyWorkspace->group;
        $workspaceHeading = trim(($monthlyWorkspace->name ?? MonthlyWorkspace::getMonthName($month)) . ' ' . $opYear->year);

        return view('payroll.workspace', compact('opYear', 'monthlyWorkspace', 'period', 'activeTab', 'group', 'workspaceHeading'));
    }

    /**
     * Export all 4 Payroll worksheets (Absensi, Borongan, Payroll, THR) as a formatted XLSX workbook.
     */
    public function exportXlsx(Request $request, int $year, int $month): BinaryFileResponse
    {
        $this->authorizeOwner($request);
        $period = $this->resolvePeriod($year, $month);
        $period->loadMissing('monthlyWorkspace', 'operationalYear');

        $monthName = $period->monthlyWorkspace?->name ?? (string) $month;
        $yearNum = $period->operationalYear?->year ?? $year;
        $fileName = sprintf('Payroll_%s_%s.xlsx', $monthName, $yearNum);

        $tmpDir = storage_path('app/tmp');
        if (!is_dir($tmpDir)) {
            mkdir($tmpDir, 0755, true);
        }
        $tmpPath = $tmpDir . '/payroll_export_' . $period->id . '_' . uniqid() . '.xlsx';
        $this->xlsxExporter->writeToPath($period, $tmpPath);

        ActivityLogger::logPayrollAction(
            'payroll_exported',
            "Ekspor workbook Payroll (.xlsx) untuk periode {$monthName} {$yearNum}.",
            $period,
            ['year' => $yearNum, 'month' => $month, 'period_id' => $period->id, 'format' => 'xlsx'],
            $request->user()
        );

        return response()->download($tmpPath, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Owner-only Payroll Analytics summary across an operational year.
     */
    public function analytics(Request $request, ?int $year = null): JsonResponse
    {
        $this->authorizeOwner($request);

        $opYear = $year
            ? OperationalYear::where('year', $year)->firstOrFail()
            : OperationalYear::orderByDesc('year')->first();

        if (!$opYear) {
            return response()->json(['status' => 'success', 'data' => ['year' => null, 'months' => []]]);
        }

        $periods = PayrollPeriod::with(['monthlyWorkspace', 'records', 'boronganSummaries', 'thrRecords'])
            ->where('operational_year_id', $opYear->id)
            ->orderBy('id')
            ->get();

        $months = $periods->map(function (PayrollPeriod $p) {
            $totals = $this->formulaEngine->evaluatePayrollPeriodTotals($p, $p->records, $p->boronganSummaries);
            $thrTotal = $this->formulaEngine->evaluateTotalThr($p->thrRecords);
            return [
                'month' => $p->monthlyWorkspace?->month,
                'month_name' => $p->monthlyWorkspace?->name,
                'employee_count' => $p->records->count(),
                'paid_count' => $p->records->where('payment_status', PayrollRecord::PAYMENT_PAID)->count(),
                'net_payroll_total' => $totals['regular_totals']['J30_net_payroll'],
                'trimming_paid_total' => $totals['total_trimming_paid'],
                'overall_payroll_total' => $totals['overall_payroll_total'],
                'thr_total' => $thrTotal,
            ];
        })->values();

        return response()->json([
            'status' => 'success',
            'data' => [
                'year' => $opYear->year,
                'active_master_employees' => PayrollEmployee::where('is_active', true)->count(),
                'months' => $months,
            ],
        ]);
    }

    public function listEmployees(Request $request): JsonResponse
    {
        $this->authorizeOwner($request);

        $onlyActive = $request->boolean('only_active', false);
        $roleType = $request->query('role_type');

        return response()->json([
            'status' => 'success',
            'data' => $this->employeeService->list($onlyActive, is_string($roleType) ? $roleType : null),
        ]);
    }

    public function storeEmployee(Request $request): JsonResponse
    {
        $this->authorizeOwner($request);

        $validated = $request->validate([
            'employee_code' => ['nullable', 'string', 'max:50', 'unique:payroll_employees,employee_code'],
            'name' => ['required', 'string', 'max:255'],
            'nik' => ['nullable', 'string', 'max:50'],
            'department' => ['nullable', 'string', 'max:100'],
            'role_type' => ['required', 'in:staf,operasional,borongan'],
            'base_salary' => ['nullable', 'numeric', 'min:0'],
            'reference_base_salary' => ['nullable', 'numeric', 'min:0'],
            'daily_allowance' => ['nullable', 'numeric', 'min:0'],
            'fixed_allowance' => ['nullable', 'numeric', 'min:0'],
            'staff_allowance' => ['nullable', 'numeric', 'min:0'],
            'default_bonus' => ['nullable', 'numeric', 'min:0'],
            'eligible_for_thr' => ['nullable', 'boolean'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_account_number' => ['nullable', 'string', 'max:100'],
            'bank_account_holder' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
            'join_date' => ['nullable', 'date'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $employee = $this->employeeService->create($validated);

        return response()->json([
            'status' => 'success',
            'data' => $employee,
        ], 201);
    }

    public function updateEmployee(Request $request, PayrollEmployee $employee): JsonResponse
    {
        $this->authorizeOwner($request);

        $validated = $request->validate([
            'employee_code' => ['nullable', 'string', 'max:50', 'unique:payroll_employees,employee_code,' . $employee->id],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'nik' => ['nullable', 'string', 'max:50'],
            'department' => ['nullable', 'string', 'max:100'],
            'role_type' => ['sometimes', 'in:staf,operasional,borongan'],
            'base_salary' => ['nullable', 'numeric', 'min:0'],
            'reference_base_salary' => ['nullable', 'numeric', 'min:0'],
            'daily_allowance' => ['nullable', 'numeric', 'min:0'],
            'fixed_allowance' => ['nullable', 'numeric', 'min:0'],
            'staff_allowance' => ['nullable', 'numeric', 'min:0'],
            'default_bonus' => ['nullable', 'numeric', 'min:0'],
            'eligible_for_thr' => ['nullable', 'boolean'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_account_number' => ['nullable', 'string', 'max:100'],
            'bank_account_holder' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
            'join_date' => ['nullable', 'date'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $updated = $this->employeeService->update($employee, $validated);

        return response()->json([
            'status' => 'success',
            'data' => $updated,
        ]);
    }

    public function destroyEmployee(Request $request, PayrollEmployee $employee): JsonResponse
    {
        $this->authorizeOwner($request);

        $this->employeeService->archiveEmployee($employee);

        return response()->json([
            'status' => 'success',
            'message' => 'Karyawan berhasil diarsipkan tanpa menghapus riwayat payroll historis.',
        ]);
    }

    public function showPeriod(Request $request, int $year, int $month): JsonResponse
    {
        $this->authorizeOwner($request);
        $period = $this->resolvePeriod($year, $month);

        return response()->json([
            'status' => 'success',
            'data' => [
                'period' => $period->load(['operationalYear', 'monthlyWorkspace']),
                'absensi' => $this->attendanceService->getWorksheetData($period),
                'borongan' => $this->boronganService->getWorksheetData($period),
                'payroll' => $this->calculationService->getWorksheetData($period),
                'thr' => $this->thrService->getWorksheetData($period),
            ],
        ]);
    }

    public function assignEmployees(Request $request, int $year, int $month): JsonResponse
    {
        $this->authorizeOwner($request);
        $period = $this->resolvePeriod($year, $month);

        $validated = $request->validate([
            'employee_ids' => ['required', 'array', 'min:1'],
            'employee_ids.*' => ['integer', 'exists:payroll_employees,id'],
        ]);

        try {
            if ($period->isLocked()) {
                throw new InvalidArgumentException('Periode payroll telah dikunci atau diarsipkan sehingga tidak dapat diubah.');
            }
            $counts = $this->workspaceInitializer->assignEmployees($period, $validated['employee_ids']);
            $summary = $this->calculationService->recalculatePeriod($period);
        } catch (InvalidArgumentException $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'status' => 'success',
            'assigned_counts' => $counts,
            'payroll' => $summary,
        ]);
    }

    public function recalculatePeriod(Request $request, int $year, int $month): JsonResponse
    {
        $this->authorizeOwner($request);
        $period = $this->resolvePeriod($year, $month);

        return response()->json([
            'status' => 'success',
            'data' => $this->calculationService->recalculatePeriod($period),
        ]);
    }

    public function formulaAudit(Request $request, int $year, int $month): JsonResponse
    {
        $this->authorizeOwner($request);
        $period = $this->resolvePeriod($year, $month);

        return response()->json([
            'status' => 'success',
            'data' => $this->formulaEngine->evaluateExternalDependencyState($period),
        ]);
    }

    public function showAbsensi(Request $request, int $year, int $month): JsonResponse
    {
        $this->authorizeOwner($request);
        $period = $this->resolvePeriod($year, $month);

        return response()->json([
            'status' => 'success',
            'data' => $this->attendanceService->getWorksheetData($period),
        ]);
    }

    public function updateAttendanceDay(Request $request, PayrollAttendance $attendance, int $dayNumber): JsonResponse
    {
        $this->authorizeOwner($request);

        $validated = $request->validate([
            'bongkar' => ['nullable', 'integer', 'min:0'],
            'muat' => ['nullable', 'integer', 'min:0'],
            'lembur' => ['nullable', 'integer', 'min:0'],
            'overtime' => ['nullable', 'integer', 'min:0'],
            'absen' => ['nullable', 'integer', 'min:0'],
        ]);

        try {
            $updated = $this->attendanceService->updateDay($attendance, $dayNumber, $validated);
        } catch (InvalidArgumentException $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'status' => 'success',
            'data' => $updated,
        ]);
    }

    public function updatePriorAbsen(Request $request, PayrollAttendance $attendance): JsonResponse
    {
        $this->authorizeOwner($request);

        $validated = $request->validate([
            'previous_accumulated_absen' => ['nullable', 'integer', 'min:0'],
        ]);

        try {
            $updated = $this->attendanceService->setPreviousAccumulatedAbsen(
                $attendance,
                $validated['previous_accumulated_absen'] ?? null
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'status' => 'success',
            'data' => $updated,
        ]);
    }

    public function showBorongan(Request $request, int $year, int $month): JsonResponse
    {
        $this->authorizeOwner($request);
        $period = $this->resolvePeriod($year, $month);

        return response()->json([
            'status' => 'success',
            'data' => $this->boronganService->getWorksheetData($period),
        ]);
    }

    public function storeBoronganBatch(Request $request, int $year, int $month): JsonResponse
    {
        $this->authorizeOwner($request);
        $period = $this->resolvePeriod($year, $month);

        $validated = $request->validate([
            'date_label' => ['required', 'string', 'max:50'],
            'transaction_date' => ['nullable', 'date'],
            'raw_material_kg' => ['nullable', 'numeric', 'min:0'],
            'rate_per_kg' => ['nullable', 'numeric', 'min:0'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'items' => ['nullable', 'array'],
            'items.*.worker_name' => ['nullable', 'string', 'max:100'],
            'items.*.employee_id' => ['nullable', 'integer', 'exists:payroll_employees,id'],
            'items.*.raw_material_kg' => ['nullable', 'numeric', 'min:0'],
            'items.*.fillet_yield_kg' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            $batch = $this->boronganService->createBatch($period, $validated);
        } catch (InvalidArgumentException $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'status' => 'success',
            'data' => $batch,
        ], 201);
    }

    public function updateBoronganBatch(Request $request, PayrollBoronganBatch $batch): JsonResponse
    {
        $this->authorizeOwner($request);

        $validated = $request->validate([
            'date_label' => ['sometimes', 'required', 'string', 'max:50'],
            'transaction_date' => ['nullable', 'date'],
            'raw_material_kg' => ['nullable', 'numeric', 'min:0'],
            'rate_per_kg' => ['nullable', 'numeric', 'min:0'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        try {
            $updated = $this->boronganService->updateBatch($batch, $validated);
        } catch (InvalidArgumentException $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'status' => 'success',
            'data' => $updated,
        ]);
    }

    public function destroyBoronganBatch(Request $request, PayrollBoronganBatch $batch): JsonResponse
    {
        $this->authorizeOwner($request);

        try {
            $this->boronganService->deleteBatch($batch);
        } catch (InvalidArgumentException $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Batch borongan berhasil dihapus.',
        ]);
    }

    public function upsertBoronganItem(Request $request, PayrollBoronganBatch $batch): JsonResponse
    {
        $this->authorizeOwner($request);

        $validated = $request->validate([
            'worker_name' => ['nullable', 'string', 'max:100'],
            'employee_id' => ['nullable', 'integer', 'exists:payroll_employees,id'],
            'raw_material_kg' => ['nullable', 'numeric', 'min:0'],
            'fillet_yield_kg' => ['nullable', 'numeric', 'min:0'],
            'rate_per_kg' => ['nullable', 'numeric', 'min:0'],
            'average_kg' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            $item = $this->boronganService->upsertWorkerItem($batch, $validated);
        } catch (InvalidArgumentException $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'status' => 'success',
            'data' => $item,
        ]);
    }

    public function updateBoronganReconciliation(Request $request, int $year, int $month): JsonResponse
    {
        $this->authorizeOwner($request);
        $period = $this->resolvePeriod($year, $month);

        $validated = $request->validate([
            'worker_name' => ['required', 'string', 'max:100'],
            'employee_id' => ['nullable', 'integer', 'exists:payroll_employees,id'],
            'pending_wage' => ['nullable', 'numeric', 'min:0'],
            'paid_wage' => ['nullable', 'numeric', 'min:0'],
            'payment_status' => ['nullable', 'in:unpaid,partial,paid'],
        ]);

        try {
            $summary = $this->boronganService->updateWorkerReconciliation($period, $validated['worker_name'], $validated);
        } catch (InvalidArgumentException $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'status' => 'success',
            'data' => $summary,
        ]);
    }

    public function showPayrollRecords(Request $request, int $year, int $month): JsonResponse
    {
        $this->authorizeOwner($request);
        $period = $this->resolvePeriod($year, $month);

        return response()->json([
            'status' => 'success',
            'data' => $this->calculationService->getWorksheetData($period),
        ]);
    }

    public function updatePayrollRecord(Request $request, PayrollRecord $record): JsonResponse
    {
        $this->authorizeOwner($request);

        $validated = $request->validate([
            'employee_group' => ['nullable', 'in:staf,operasional'],
            'base_salary' => ['nullable', 'numeric', 'min:0'],
            'reference_base_salary' => ['nullable', 'numeric', 'min:0'],
            'bonus' => ['nullable', 'numeric', 'min:0'],
            'staff_allowance' => ['nullable', 'numeric', 'min:0'],
            'daily_allowance_factor' => ['nullable', 'numeric', 'min:0'],
            'allowances_total' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);

        try {
            $updated = $this->calculationService->updatePayrollInputs($record, $validated);
        } catch (InvalidArgumentException $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'status' => 'success',
            'data' => $updated,
        ]);
    }

    public function updatePayrollPaymentStatus(Request $request, PayrollRecord $record): JsonResponse
    {
        $this->authorizeOwner($request);

        $validated = $request->validate([
            'payment_status' => ['required', 'in:unpaid,pending,paid'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'payment_reference' => ['nullable', 'string', 'max:100'],
        ]);

        try {
            $updated = $this->calculationService->updatePaymentStatus(
                $record,
                $validated['payment_status'],
                $validated['payment_method'] ?? null,
                $validated['payment_reference'] ?? null
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'status' => 'success',
            'data' => $updated,
        ]);
    }

    public function showThr(Request $request, int $year, int $month): JsonResponse
    {
        $this->authorizeOwner($request);
        $period = $this->resolvePeriod($year, $month);

        return response()->json([
            'status' => 'success',
            'data' => $this->thrService->getWorksheetData($period),
        ]);
    }

    public function updateThrRecord(Request $request, PayrollThrRecord $thrRecord): JsonResponse
    {
        $this->authorizeOwner($request);

        $validated = $request->validate([
            'base_salary' => ['nullable', 'numeric', 'min:0'],
            'service_months' => ['nullable', 'integer', 'min:0', 'max:255'],
            'thr_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_status' => ['nullable', 'in:unpaid,pending,paid'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'payment_reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
        ]);

        try {
            $updated = $this->thrService->updateThrRecord($thrRecord, $validated);
        } catch (InvalidArgumentException $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'status' => 'success',
            'data' => $updated,
        ]);
    }

    private function authorizeOwner(Request $request): void
    {
        $user = $request->user();
        if (!$user) {
            abort(403, 'Akses ditolak: Autentikasi diperlukan.');
        }

        $user->refresh();

        abort_unless(
            $user->isOwner() && $user->isActive(),
            403,
            'Akses ditolak: Modul Payroll hanya dapat diakses oleh Owner.'
        );
    }

    private function resolvePeriod(int $year, int $month): PayrollPeriod
    {
        $opYear = OperationalYear::where('year', $year)->firstOrFail();
        $workspace = MonthlyWorkspace::where('year_id', $opYear->id)
            ->where('month', $month)
            ->firstOrFail();

        return $workspace->payrollPeriod ?? $this->workspaceInitializer->initializePeriod($workspace);
    }
}
