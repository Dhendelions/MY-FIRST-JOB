<?php

namespace App\Livewire;

use App\Events\PayrollPeriodUpdated;
use App\Models\PayrollAttendance;
use App\Models\PayrollBoronganBatch;
use App\Models\PayrollEmployee;
use App\Models\PayrollPeriod;
use App\Models\PayrollRecord;
use App\Models\PayrollThrRecord;
use App\Services\Payroll\DecimalMath;
use App\Services\Payroll\PayrollAttendanceService;
use App\Services\Payroll\PayrollBoronganService;
use App\Services\Payroll\PayrollCalculationService;
use App\Services\Payroll\PayrollEmployeeService;
use App\Services\Payroll\PayrollFormulaParityEngine;
use App\Services\Payroll\PayrollThrService;
use App\Services\PayrollWorkspaceInitializer;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

class PayrollWorkspace extends Component
{
    #[Locked]
    public int $periodId;
    public string $activeTab = 'absensi';

    public bool $showEmployeeModal = false;
    public bool $showBatchModal = false;
    public bool $showAuditModal = false;

    /** @var array<int, int|string> */
    public array $selectedEmployeeIds = [];

    // New Master Employee Form
    public string $newEmpName = '';
    public string $newEmpCode = '';
    public string $newEmpDept = 'Produksi';
    public string $newEmpRole = 'operasional';
    public string $newEmpSalary = '';
    public string $newEmpRefSalary = '';
    public string $newEmpStaffAllowance = '';
    public bool $newEmpAutoAssign = true;

    // Edit Master Employee Form
    public ?int $editingEmployeeId = null;
    public string $editEmpName = '';
    public string $editEmpCode = '';
    public string $editEmpDept = 'Produksi';
    public string $editEmpRole = 'operasional';
    public string $editEmpSalary = '';
    public string $editEmpRefSalary = '';
    public string $editEmpStaffAllowance = '';
    public bool $editEmpActive = true;

    // New Borongan Batch Form
    public string $newBatchDateLabel = '';
    public string $newBatchDate = '';
    public string $newBatchRawMaterialKg = '';
    public string $newBatchRatePerKg = '';

    public function boot(): void
    {
        $this->authorizeOwner();
    }

    public function mount(int $periodId, string $activeTab = 'absensi'): void
    {
        $this->authorizeOwner();

        $this->periodId = $periodId;
        $validTabs = ['absensi', 'borongan', 'payroll', 'thr'];
        $this->activeTab = in_array($activeTab, $validTabs, true) ? $activeTab : 'absensi';

        $period = $this->loadPeriod();
        if ($period->records()->count() === 0 && $period->attendances()->count() === 0) {
            app(PayrollWorkspaceInitializer::class)->ensureTemplateRosterForPeriod($period);
            $period = $this->loadPeriod();
        }
        $this->newBatchRatePerKg = (string) ($period->trimming_rate_per_kg ?? '1650');
    }

    public function switchTab(string $tab): void
    {
        $validTabs = ['absensi', 'borongan', 'payroll', 'thr'];
        if (in_array($tab, $validTabs, true)) {
            $this->activeTab = $tab;
        }
    }

    /**
     * Batched debounced autosave endpoint invoked by Alpine.js when one or more cells change.
     * Supports existing ID-based changes AND 1:1 Excel slot edits (including creating records
     * dynamically inside the 35 additional empty rows or editing employee names & constants).
     *
     * @param array<int, array<string, mixed>> $changes
     */
    public function saveBatch(array $changes): array
    {
        abort_unless(Auth::user()?->isOwner(), 403);

        $period = $this->loadPeriod();
        if ($period->isLocked()) {
            $this->dispatch('toast', message: 'Periode telah dikunci/diarsipkan (Hanya Baca).', type: 'error');
            return ['status' => 'error', 'message' => 'Periode dikunci'];
        }

        if ($changes === []) {
            return ['status' => 'ok', 'saved_count' => 0];
        }

        // Optimistic version check per edited cell key to prevent silent overwrites
        foreach ($changes as $change) {
            $collabKey = trim((string) ($change['collab_key'] ?? ''));
            if ($collabKey === '' || !array_key_exists('expected_version', $change) || $change['expected_version'] === null) {
                continue;
            }
            $expectedVersion = (int) $change['expected_version'];
            $currentVersion = (int) Cache::get($this->payrollVersionCacheKey($period->id, $collabKey), 0);
            if ($expectedVersion !== $currentVersion) {
                $msg = 'Konflik edit: sel yang Anda ubah baru saja disimpan di sesi lain. Data terbaru telah dimuat ulang.';
                $this->dispatch('payroll-conflict', collabKey: $collabKey, currentVersion: $currentVersion);
                $this->dispatch('payroll-save-error', message: $msg);
                $this->dispatch('toast', message: $msg, type: 'warning');
                return [
                    'status' => 'conflict',
                    'message' => $msg,
                    'conflict_key' => $collabKey,
                    'current_version' => $currentVersion,
                ];
            }
        }

        $attendanceService = app(PayrollAttendanceService::class);
        $boronganService = app(PayrollBoronganService::class);
        $calculationService = app(PayrollCalculationService::class);
        $thrService = app(PayrollThrService::class);
        $employeeService = app(PayrollEmployeeService::class);
        $initializer = app(PayrollWorkspaceInitializer::class);

        try {
            DB::transaction(function () use (
                $changes,
                $period,
                $attendanceService,
                $boronganService,
                $calculationService,
                $thrService,
                $employeeService,
                $initializer
            ) {
                $attDayGroups = [];
                $attPriorUpdates = [];
                $boronganBatchUpdates = [];
                $boronganItemGroups = [];
                $boronganReconGroups = [];
                $payrollRecordGroups = [];
                $thrRecordGroups = [];
                $employeeNameUpdates = [];
                $periodConfigUpdates = [];
                $slotOpsChanges = [];
                $slotStafChanges = [];
                $boronganSlotChanges = [];

                foreach ($changes as $change) {
                    $type = (string) ($change['type'] ?? '');
                    $val = $change['value'] ?? null;

                    if ($type === 'absensi_day') {
                        $attId = (int) ($change['attendance_id'] ?? 0);
                        $dayNum = (int) ($change['day_number'] ?? 0);
                        $field = (string) ($change['field'] ?? '');
                        if ($attId > 0 && $dayNum > 0 && in_array($field, ['bongkar', 'muat', 'lembur', 'overtime', 'absen'], true)) {
                            $parsed = ($val === null || trim((string) $val) === '') ? null : (int) $val;
                            if ($parsed !== null && $parsed < 0) {
                                throw new InvalidArgumentException('Nilai absensi tidak boleh bernilai negatif.');
                            }
                            $attDayGroups[$attId][$dayNum][$field] = $parsed;
                        }
                    } elseif ($type === 'absensi_prior') {
                        $attId = (int) ($change['attendance_id'] ?? 0);
                        if ($attId > 0) {
                            $parsed = ($val === null || trim((string) $val) === '') ? null : (int) $val;
                            if ($parsed !== null && $parsed < 0) {
                                throw new InvalidArgumentException('Nilai akumulasi absen sebelumnya tidak boleh negatif.');
                            }
                            $attPriorUpdates[$attId] = $parsed;
                        }
                    } elseif ($type === 'borongan_batch') {
                        $batchId = (int) ($change['batch_id'] ?? 0);
                        $field = (string) ($change['field'] ?? '');
                        if ($batchId > 0 && in_array($field, ['date_label', 'raw_material_kg', 'rate_per_kg'], true)) {
                            if (in_array($field, ['raw_material_kg', 'rate_per_kg'], true)) {
                                $parsed = $this->parseDecimalOrNull($val);
                                if ($parsed !== null && $parsed < 0) {
                                    throw new InvalidArgumentException('Nilai berat/tarif borongan tidak boleh negatif.');
                                }
                                $boronganBatchUpdates[$batchId][$field] = $parsed;
                            } else {
                                $boronganBatchUpdates[$batchId][$field] = (string) $val;
                            }
                        }
                    } elseif ($type === 'borongan_item') {
                        $batchId = (int) ($change['batch_id'] ?? 0);
                        $worker = trim((string) ($change['worker_name'] ?? ''));
                        $field = (string) ($change['field'] ?? '');
                        if ($batchId > 0 && $worker !== '' && in_array($field, ['raw_material_kg', 'fillet_yield_kg'], true)) {
                            $parsed = $this->parseDecimalOrNull($val);
                            if ($parsed !== null && $parsed < 0) {
                                throw new InvalidArgumentException('Nilai kg borongan tidak boleh negatif.');
                            }
                            $boronganItemGroups["{$batchId}::{$worker}"]['batch_id'] = $batchId;
                            $boronganItemGroups["{$batchId}::{$worker}"]['worker_name'] = $worker;
                            $boronganItemGroups["{$batchId}::{$worker}"]['fields'][$field] = $parsed;
                        }
                    } elseif ($type === 'borongan_reconciliation') {
                        $worker = trim((string) ($change['worker_name'] ?? ''));
                        $field = (string) ($change['field'] ?? '');
                        if ($worker !== '' && in_array($field, ['pending_wage', 'paid_wage', 'payment_status'], true)) {
                            if ($field === 'payment_status') {
                                $boronganReconGroups[$worker][$field] = (string) $val;
                            } else {
                                $parsed = $this->parseDecimalOrNull($val);
                                if ($parsed !== null && $parsed < 0) {
                                    throw new InvalidArgumentException('Nominal pembayaran/pendingan tidak boleh negatif.');
                                }
                                $boronganReconGroups[$worker][$field] = $parsed;
                            }
                        }
                    } elseif ($type === 'payroll_record') {
                        $recId = (int) ($change['record_id'] ?? 0);
                        $field = (string) ($change['field'] ?? '');
                        $allowedFields = [
                            'base_salary', 'reference_base_salary', 'bonus', 'staff_allowance',
                            'employee_group', 'payment_status', 'notes', 'month_note', 'absensi_note',
                        ];
                        if ($recId > 0 && in_array($field, $allowedFields, true)) {
                            if (in_array($field, ['base_salary', 'reference_base_salary', 'bonus', 'staff_allowance'], true)) {
                                $parsed = $this->parseDecimalOrNull($val);
                                if ($parsed !== null && $parsed < 0) {
                                    throw new InvalidArgumentException('Nominal komponen gaji tidak boleh negatif.');
                                }
                                $payrollRecordGroups[$recId]['inputs'][$field] = $parsed;
                            } elseif ($field === 'payment_status') {
                                $payrollRecordGroups[$recId]['payment_status'] = (string) $val;
                            } else {
                                $payrollRecordGroups[$recId]['inputs'][$field] = $val;
                            }
                        }
                    } elseif ($type === 'thr_record') {
                        $thrId = (int) ($change['thr_id'] ?? 0);
                        $field = (string) ($change['field'] ?? '');
                        if ($thrId > 0 && in_array($field, ['base_salary', 'service_months', 'month_note', 'thr_amount', 'payment_status', 'notes'], true)) {
                            if (in_array($field, ['base_salary', 'thr_amount'], true)) {
                                $parsed = $this->parseDecimalOrNull($val);
                                if ($parsed !== null && $parsed < 0) {
                                    throw new InvalidArgumentException('Nominal THR/gaji tidak boleh negatif.');
                                }
                                $thrRecordGroups[$thrId][$field] = $parsed;
                            } elseif ($field === 'service_months') {
                                $parsed = ($val === null || trim((string) $val) === '') ? null : max(0, (int) $val);
                                $thrRecordGroups[$thrId][$field] = $parsed;
                            } else {
                                $thrRecordGroups[$thrId][$field] = $val;
                            }
                        }
                    } elseif ($type === 'employee_name') {
                        $empId = (int) ($change['employee_id'] ?? 0);
                        $name = trim((string) $val);
                        if ($empId > 0 && $name !== '') {
                            $employeeNameUpdates[$empId] = $name;
                        }
                    } elseif ($type === 'period_config') {
                        $field = (string) ($change['field'] ?? '');
                        if (in_array($field, ['trimming_rate_per_kg', 'payroll_target_budget', 'trimming_target_budget'], true)) {
                            $parsed = $this->parseDecimalOrNull($val);
                            if ($parsed !== null && $parsed < 0) {
                                throw new InvalidArgumentException('Konfigurasi tarif/anggaran tidak boleh bernilai negatif.');
                            }
                            $periodConfigUpdates[$field] = $parsed ?? 0.0;
                        }
                    } elseif ($type === 'slot_ops') {
                        $slotOrder = (int) ($change['slot_order'] ?? 0);
                        if ($slotOrder > 0 && $slotOrder <= 200) {
                            $slotOpsChanges[$slotOrder][] = $change;
                        }
                    } elseif ($type === 'slot_staf') {
                        $slotOrder = (int) ($change['slot_order'] ?? 0);
                        if ($slotOrder > 0 && $slotOrder <= 50) {
                            $slotStafChanges[$slotOrder][] = $change;
                        }
                    } elseif ($type === 'borongan_slot') {
                        $slotOrder = (int) ($change['slot_order'] ?? 0);
                        if ($slotOrder > 0 && $slotOrder <= 200) {
                            $boronganSlotChanges[$slotOrder][] = $change;
                        }
                    }
                }

                // 0. Period config edits (e.g. Borongan D1 rate, Payroll J31 / F38 target budgets)
                if ($periodConfigUpdates !== []) {
                    $rateChanged = array_key_exists('trimming_rate_per_kg', $periodConfigUpdates)
                        && (float) $periodConfigUpdates['trimming_rate_per_kg'] !== (float) $period->trimming_rate_per_kg;

                    $period->update($periodConfigUpdates);
                    $period->refresh();

                    if ($rateChanged) {
                        $newRate = (float) $period->trimming_rate_per_kg;
                        foreach ($period->boronganBatches()->with('items')->get() as $batch) {
                            $boronganService->updateBatch($batch, ['rate_per_kg' => $newRate]);
                            foreach ($batch->items as $bItem) {
                                $boronganService->upsertWorkerItem($batch->fresh(), [
                                    'worker_name' => $bItem->worker_name,
                                    'raw_material_kg' => $bItem->raw_material_kg,
                                    'fillet_yield_kg' => $bItem->fillet_yield_kg,
                                    'rate_per_kg' => $newRate,
                                ]);
                            }
                        }
                    }
                }

                // 0b. Materialize empty operational slots (including the 35 additional empty rows) if edited
                foreach ($slotOpsChanges as $slotOrder => $slotEvents) {
                    $nameCandidate = null;
                    $hasNonEmptyInput = false;
                    foreach ($slotEvents as $ev) {
                        $v = trim((string) ($ev['value'] ?? ''));
                        if ($v !== '') {
                            $hasNonEmptyInput = true;
                        }
                        if (($ev['field'] ?? '') === 'name' && $v !== '') {
                            $nameCandidate = $v;
                        }
                    }

                    $att = PayrollAttendance::where('payroll_period_id', $period->id)
                        ->where('row_order', $slotOrder)
                        ->first();
                    $rec = PayrollRecord::where('payroll_period_id', $period->id)
                        ->where('employee_group', 'operasional')
                        ->where('row_order', $slotOrder)
                        ->first();
                    $thr = PayrollThrRecord::where('payroll_period_id', $period->id)
                        ->where('row_order', $slotOrder)
                        ->first();

                    if (!$att && !$rec && !$thr) {
                        if (!$hasNonEmptyInput) {
                            continue;
                        }
                        $emp = PayrollEmployee::create([
                            'name' => $nameCandidate ?? "Karyawan #{$slotOrder}",
                            'department' => 'Produksi',
                            'role_type' => PayrollEmployee::ROLE_OPERASIONAL,
                            'eligible_for_thr' => true,
                            'is_active' => true,
                            'sort_order' => $slotOrder,
                        ]);
                        $initializer->assignEmployees($period, [$emp->id]);

                        // Align row_order explicitly to exact template slot number
                        PayrollAttendance::where('payroll_period_id', $period->id)
                            ->where('employee_id', $emp->id)
                            ->update(['row_order' => $slotOrder]);
                        PayrollRecord::where('payroll_period_id', $period->id)
                            ->where('employee_id', $emp->id)
                            ->update(['row_order' => $slotOrder]);
                        PayrollThrRecord::where('payroll_period_id', $period->id)
                            ->where('employee_id', $emp->id)
                            ->update(['row_order' => $slotOrder]);

                        $att = PayrollAttendance::where('payroll_period_id', $period->id)->where('employee_id', $emp->id)->first();
                        $rec = PayrollRecord::where('payroll_period_id', $period->id)->where('employee_id', $emp->id)->first();
                        $thr = PayrollThrRecord::where('payroll_period_id', $period->id)->where('employee_id', $emp->id)->first();
                    }

                    foreach ($slotEvents as $ev) {
                        $f = (string) ($ev['field'] ?? '');
                        $v = $ev['value'] ?? null;
                        if ($f === 'name' && trim((string) $v) !== '') {
                            $empId = $att?->employee_id ?? $rec?->employee_id ?? $thr?->employee_id;
                            if ($empId) {
                                $employeeNameUpdates[$empId] = trim((string) $v);
                            }
                        } elseif ($f === 'absensi_day' && $att) {
                            $dayNum = (int) ($ev['day_number'] ?? 0);
                            $sub = (string) ($ev['sub_field'] ?? '');
                            if ($dayNum > 0 && in_array($sub, ['bongkar', 'muat', 'lembur', 'overtime', 'absen'], true)) {
                                $parsed = ($v === null || trim((string) $v) === '') ? null : (int) $v;
                                if ($parsed !== null && $parsed < 0) {
                                    throw new InvalidArgumentException('Nilai absensi tidak boleh bernilai negatif.');
                                }
                                $attDayGroups[$att->id][$dayNum][$sub] = $parsed;
                            }
                        } elseif ($f === 'absensi_prior' && $att) {
                            $parsed = ($v === null || trim((string) $v) === '') ? null : (int) $v;
                            $attPriorUpdates[$att->id] = $parsed;
                        } elseif (str_starts_with($f, 'payroll_') && $rec) {
                            $pField = substr($f, 8);
                            if (in_array($pField, ['base_salary', 'reference_base_salary', 'bonus', 'staff_allowance'], true)) {
                                $payrollRecordGroups[$rec->id]['inputs'][$pField] = $this->parseDecimalOrNull($v);
                            } elseif ($pField === 'payment_status') {
                                $payrollRecordGroups[$rec->id]['payment_status'] = (string) $v;
                            } elseif (in_array($pField, ['month_note', 'absensi_note', 'notes'], true)) {
                                $payrollRecordGroups[$rec->id]['inputs'][$pField] = $v;
                            }
                        } elseif (str_starts_with($f, 'thr_') && $thr) {
                            $tField = substr($f, 4);
                            if (in_array($tField, ['base_salary', 'thr_amount'], true)) {
                                $thrRecordGroups[$thr->id][$tField] = $this->parseDecimalOrNull($v);
                            } elseif (in_array($tField, ['month_note', 'payment_status', 'notes'], true)) {
                                $thrRecordGroups[$thr->id][$tField] = $v;
                            }
                        }
                    }
                }

                // 0c. Materialize empty Staf slots (Payroll rows 2..5) if edited
                foreach ($slotStafChanges as $slotOrder => $slotEvents) {
                    $nameCandidate = null;
                    $hasNonEmptyInput = false;
                    foreach ($slotEvents as $ev) {
                        $v = trim((string) ($ev['value'] ?? ''));
                        if ($v !== '') {
                            $hasNonEmptyInput = true;
                        }
                        if (($ev['field'] ?? '') === 'name' && $v !== '') {
                            $nameCandidate = $v;
                        }
                    }

                    $rec = PayrollRecord::where('payroll_period_id', $period->id)
                        ->where('employee_group', 'staf')
                        ->where('row_order', $slotOrder)
                        ->first();

                    if (!$rec) {
                        if (!$hasNonEmptyInput) {
                            continue;
                        }
                        $emp = PayrollEmployee::create([
                            'name' => $nameCandidate ?? "Staf #{$slotOrder}",
                            'department' => 'Manajemen',
                            'role_type' => PayrollEmployee::ROLE_STAF,
                            'eligible_for_thr' => false,
                            'is_active' => true,
                            'sort_order' => $slotOrder,
                        ]);
                        $rec = PayrollRecord::create([
                            'payroll_period_id' => $period->id,
                            'employee_id' => $emp->id,
                            'row_order' => $slotOrder,
                            'employee_group' => 'staf',
                            'daily_allowance_factor' => $period->daily_allowance_constant ?? PayrollWorkspaceInitializer::DEFAULT_DAILY_ALLOWANCE_CONSTANT,
                            'payment_status' => PayrollRecord::PAYMENT_UNPAID,
                        ]);
                    }

                    foreach ($slotEvents as $ev) {
                        $f = (string) ($ev['field'] ?? '');
                        $v = $ev['value'] ?? null;
                        if ($f === 'name' && trim((string) $v) !== '') {
                            $employeeNameUpdates[$rec->employee_id] = trim((string) $v);
                        } elseif (in_array($f, ['base_salary', 'reference_base_salary', 'bonus', 'staff_allowance'], true)) {
                            $payrollRecordGroups[$rec->id]['inputs'][$f] = $this->parseDecimalOrNull($v);
                        } elseif ($f === 'payment_status') {
                            $payrollRecordGroups[$rec->id]['payment_status'] = (string) $v;
                        } elseif (in_array($f, ['month_note', 'absensi_note', 'notes'], true)) {
                            $payrollRecordGroups[$rec->id]['inputs'][$f] = $v;
                        }
                    }
                }

                // 0d. Materialize empty Borongan slots (13 initial + 35 empty rows = 48 rows) if edited
                foreach ($boronganSlotChanges as $slotOrder => $slotEvents) {
                    $dateLabelCandidate = '';
                    $hasNonEmpty = false;
                    foreach ($slotEvents as $ev) {
                        $v = trim((string) ($ev['value'] ?? ''));
                        if ($v !== '') {
                            $hasNonEmpty = true;
                        }
                        if (($ev['field'] ?? '') === 'date_label' && $v !== '') {
                            $dateLabelCandidate = $v;
                        }
                    }

                    $batch = PayrollBoronganBatch::where('payroll_period_id', $period->id)
                        ->where('sort_order', $slotOrder)
                        ->first();

                    if (!$batch) {
                        if (!$hasNonEmpty) {
                            continue;
                        }
                        $batch = $boronganService->createBatch($period, [
                            'date_label' => $dateLabelCandidate !== '' ? $dateLabelCandidate : "Baris {$slotOrder}",
                            'sort_order' => $slotOrder,
                            'rate_per_kg' => $period->trimming_rate_per_kg,
                        ]);
                    }

                    foreach ($slotEvents as $ev) {
                        $f = (string) ($ev['field'] ?? '');
                        $v = $ev['value'] ?? null;
                        if (in_array($f, ['date_label', 'raw_material_kg'], true)) {
                            $boronganBatchUpdates[$batch->id][$f] = $f === 'raw_material_kg'
                                ? $this->parseDecimalOrNull($v)
                                : (string) $v;
                        } elseif (in_array($f, ['item_raw_material_kg', 'item_fillet_yield_kg'], true)) {
                            $worker = trim((string) ($ev['worker_name'] ?? ''));
                            $itemField = $f === 'item_raw_material_kg' ? 'raw_material_kg' : 'fillet_yield_kg';
                            if ($worker !== '') {
                                $parsed = $this->parseDecimalOrNull($v);
                                if ($parsed !== null && $parsed < 0) {
                                    throw new InvalidArgumentException('Nilai kg borongan tidak boleh negatif.');
                                }
                                $boronganItemGroups["{$batch->id}::{$worker}"]['batch_id'] = $batch->id;
                                $boronganItemGroups["{$batch->id}::{$worker}"]['worker_name'] = $worker;
                                $boronganItemGroups["{$batch->id}::{$worker}"]['fields'][$itemField] = $parsed;
                            }
                        }
                    }
                }

                // 1. Apply employee name updates
                foreach ($employeeNameUpdates as $empId => $newName) {
                    $emp = PayrollEmployee::find($empId);
                    if ($emp && $emp->name !== $newName) {
                        $employeeService->update($emp, ['name' => $newName]);
                    }
                }

                foreach ($attDayGroups as $attId => $daysByNum) {
                    $att = PayrollAttendance::where('payroll_period_id', $period->id)->findOrFail($attId);
                    $attendanceService->bulkUpdateDays($att, $daysByNum);
                }

                foreach ($attPriorUpdates as $attId => $priorVal) {
                    $att = PayrollAttendance::where('payroll_period_id', $period->id)->findOrFail($attId);
                    $attendanceService->setPreviousAccumulatedAbsen($att, $priorVal);
                }

                foreach ($boronganBatchUpdates as $batchId => $fields) {
                    $batch = PayrollBoronganBatch::where('payroll_period_id', $period->id)->findOrFail($batchId);
                    $boronganService->updateBatch($batch, $fields);
                }

                foreach ($boronganItemGroups as $group) {
                    $batch = PayrollBoronganBatch::where('payroll_period_id', $period->id)->findOrFail($group['batch_id']);
                    $existingItem = $batch->items()->where('worker_name', $group['worker_name'])->first();
                    $payload = array_merge([
                        'worker_name' => $group['worker_name'],
                        'raw_material_kg' => $existingItem?->raw_material_kg,
                        'fillet_yield_kg' => $existingItem?->fillet_yield_kg,
                    ], $group['fields']);
                    $boronganService->upsertWorkerItem($batch, $payload);
                }

                foreach ($boronganReconGroups as $workerName => $fields) {
                    $boronganService->updateWorkerReconciliation($period, $workerName, $fields);
                }

                foreach ($payrollRecordGroups as $recId => $group) {
                    $rec = PayrollRecord::where('payroll_period_id', $period->id)->findOrFail($recId);
                    if (!empty($group['inputs'])) {
                        $calculationService->updatePayrollInputs($rec, $group['inputs']);
                    }
                    if (!empty($group['payment_status'])) {
                        $calculationService->updatePaymentStatus($rec, $group['payment_status']);
                    }
                }

                foreach ($thrRecordGroups as $thrId => $fields) {
                    $thrRec = PayrollThrRecord::where('payroll_period_id', $period->id)->findOrFail($thrId);
                    $thrService->updateThrRecord($thrRec, $fields);
                }
            });

            $versions = [];
            $appliedChanges = [];
            $versionMapKey = $this->payrollVersionMapCacheKey($period->id);
            $versionMap = Cache::get($versionMapKey, []);
            foreach ($changes as $change) {
                $collabKey = trim((string) ($change['collab_key'] ?? ''));
                $nextVer = null;
                if ($collabKey !== '') {
                    $cacheKey = $this->payrollVersionCacheKey($period->id, $collabKey);
                    $nextVer = ((int) Cache::get($cacheKey, 0)) + 1;
                    Cache::put($cacheKey, $nextVer, now()->addDays(7));
                    $versions[$collabKey] = $nextVer;
                    $versionMap[$collabKey] = $nextVer;
                }
                $appliedChanges[] = [
                    'collab_key' => $collabKey,
                    'dom_sig' => (string) ($change['dom_sig'] ?? ''),
                    'type' => (string) ($change['type'] ?? ''),
                    'value' => $change['value'] ?? null,
                    'version' => $nextVer,
                ];
            }
            if ($versions !== []) {
                Cache::put($versionMapKey, $versionMap, now()->addDays(7));
            }

            \App\Support\RealtimeBroadcaster::toOthers(new PayrollPeriodUpdated(
                periodId: $period->id,
                tab: $this->activeTab,
                action: 'batch_saved',
                appliedChanges: $appliedChanges,
                versions: $versions,
                editor: PayrollPeriodUpdated::editorFromUser(Auth::user()),
                savedAt: now()->format('H:i:s'),
            ));

            $this->dispatch('payroll-saved', message: 'Perubahan tersimpan');
            return ['status' => 'ok', 'saved_count' => count($changes), 'versions' => $versions];
        } catch (Throwable $e) {
            $msg = $e->getMessage() ?: 'Gagal menyimpan perubahan payroll.';
            $this->dispatch('payroll-save-error', message: $msg);
            $this->dispatch('toast', message: $msg, type: 'error');
            return ['status' => 'error', 'message' => $msg];
        }
    }

    public function openEmployeeModal(): void
    {
        abort_unless(Auth::user()?->isOwner(), 403);
        $period = $this->loadPeriod();

        $existingRegularIds = $period->records()->pluck('employee_id')->all();
        $existingBoronganIds = $period->boronganSummaries()->whereNotNull('employee_id')->pluck('employee_id')->all();
        $this->selectedEmployeeIds = array_values(array_unique(array_merge($existingRegularIds, $existingBoronganIds)));

        $this->editingEmployeeId = null;
        $this->showEmployeeModal = true;
    }

    public function assignSelectedEmployees(): void
    {
        abort_unless(Auth::user()?->isOwner(), 403);
        $period = $this->loadPeriod();
        if ($period->isLocked()) {
            $this->dispatch('toast', message: 'Periode telah dikunci/diarsipkan.', type: 'error');
            return;
        }

        $ids = array_values(array_filter(array_map('intval', $this->selectedEmployeeIds)));
        if ($ids === []) {
            $this->dispatch('toast', message: 'Pilih minimal satu karyawan aktif untuk ditambahkan.', type: 'info');
            return;
        }

        $counts = app(PayrollWorkspaceInitializer::class)->assignEmployees($period, $ids);
        app(PayrollCalculationService::class)->recalculatePeriod($period);

        $this->showEmployeeModal = false;
        $totalAdded = ($counts['payroll_records'] ?? 0) + ($counts['borongan_summaries'] ?? 0);
        if ($totalAdded > 0) {
            $this->broadcastPayrollStructure($period, 'employees_assigned');
        }
        $this->dispatch('toast', message: $totalAdded > 0 ? "{$totalAdded} karyawan berhasil ditetapkan ke periode ini." : 'Karyawan terpilih sudah terdaftar di periode ini.', type: 'success');
    }

    public function createMasterEmployee(): void
    {
        abort_unless(Auth::user()?->isOwner(), 403);
        $this->validate([
            'newEmpName' => ['required', 'string', 'max:255'],
            'newEmpCode' => ['nullable', 'string', 'max:50', 'unique:payroll_employees,employee_code'],
            'newEmpDept' => ['nullable', 'string', 'max:100'],
            'newEmpRole' => ['required', 'in:staf,operasional,borongan'],
            'newEmpSalary' => ['nullable', 'numeric', 'min:0'],
            'newEmpRefSalary' => ['nullable', 'numeric', 'min:0'],
            'newEmpStaffAllowance' => ['nullable', 'numeric', 'min:0'],
        ], [
            'newEmpName.required' => 'Nama karyawan wajib diisi.',
            'newEmpCode.unique' => 'Kode karyawan sudah terdaftar.',
        ]);

        $employee = app(PayrollEmployeeService::class)->create([
            'employee_code' => trim($this->newEmpCode) !== '' ? trim($this->newEmpCode) : null,
            'name' => trim($this->newEmpName),
            'department' => trim($this->newEmpDept) !== '' ? trim($this->newEmpDept) : 'Produksi',
            'role_type' => $this->newEmpRole,
            'base_salary' => $this->newEmpSalary !== '' ? (float) $this->newEmpSalary : 0,
            'reference_base_salary' => $this->newEmpRefSalary !== '' ? (float) $this->newEmpRefSalary : 0,
            'staff_allowance' => $this->newEmpStaffAllowance !== '' ? (float) $this->newEmpStaffAllowance : 0,
            'is_active' => true,
        ]);

        if ($this->newEmpAutoAssign) {
            $period = $this->loadPeriod();
            if (!$period->isLocked()) {
                app(PayrollWorkspaceInitializer::class)->assignEmployees($period, [$employee->id]);
                app(PayrollCalculationService::class)->recalculatePeriod($period);
                if (!in_array($employee->id, $this->selectedEmployeeIds, true)) {
                    $this->selectedEmployeeIds[] = $employee->id;
                }
            }
        }

        $this->reset(['newEmpName', 'newEmpCode', 'newEmpSalary', 'newEmpRefSalary', 'newEmpStaffAllowance']);
        $this->newEmpDept = 'Produksi';
        $this->newEmpRole = 'operasional';

        $this->dispatch('toast', message: "Karyawan master '{$employee->name}' berhasil ditambahkan.", type: 'success');
    }

    public function editMasterEmployee(int $employeeId): void
    {
        abort_unless(Auth::user()?->isOwner(), 403);
        $emp = PayrollEmployee::findOrFail($employeeId);

        $this->editingEmployeeId = $emp->id;
        $this->editEmpName = $emp->name;
        $this->editEmpCode = (string) ($emp->employee_code ?? '');
        $this->editEmpDept = (string) ($emp->department ?? 'Produksi');
        $this->editEmpRole = (string) $emp->role_type;
        $this->editEmpSalary = (float) $emp->base_salary > 0 ? (string) $emp->base_salary : '';
        $this->editEmpRefSalary = (float) $emp->reference_base_salary > 0 ? (string) $emp->reference_base_salary : '';
        $this->editEmpStaffAllowance = (float) $emp->staff_allowance > 0 ? (string) $emp->staff_allowance : '';
        $this->editEmpActive = (bool) $emp->is_active;
    }

    public function updateMasterEmployee(): void
    {
        abort_unless(Auth::user()?->isOwner(), 403);
        if (!$this->editingEmployeeId) {
            return;
        }

        $emp = PayrollEmployee::findOrFail($this->editingEmployeeId);
        $this->validate([
            'editEmpName' => ['required', 'string', 'max:255'],
            'editEmpCode' => ['nullable', 'string', 'max:50', 'unique:payroll_employees,employee_code,' . $emp->id],
            'editEmpDept' => ['nullable', 'string', 'max:100'],
            'editEmpRole' => ['required', 'in:staf,operasional,borongan'],
            'editEmpSalary' => ['nullable', 'numeric', 'min:0'],
            'editEmpRefSalary' => ['nullable', 'numeric', 'min:0'],
            'editEmpStaffAllowance' => ['nullable', 'numeric', 'min:0'],
        ]);

        app(PayrollEmployeeService::class)->update($emp, [
            'name' => $this->editEmpName,
            'employee_code' => trim($this->editEmpCode) !== '' ? trim($this->editEmpCode) : null,
            'department' => trim($this->editEmpDept) !== '' ? trim($this->editEmpDept) : 'Produksi',
            'role_type' => $this->editEmpRole,
            'base_salary' => $this->editEmpSalary !== '' ? (float) $this->editEmpSalary : 0,
            'reference_base_salary' => $this->editEmpRefSalary !== '' ? (float) $this->editEmpRefSalary : 0,
            'staff_allowance' => $this->editEmpStaffAllowance !== '' ? (float) $this->editEmpStaffAllowance : 0,
            'is_active' => $this->editEmpActive,
        ]);

        $this->editingEmployeeId = null;
        $this->dispatch('toast', message: 'Data master karyawan diperbarui (periode historis tetap terjaga).', type: 'success');
    }

    public function archiveMasterEmployee(int $employeeId): void
    {
        abort_unless(Auth::user()?->isOwner(), 403);
        $emp = PayrollEmployee::findOrFail($employeeId);
        app(PayrollEmployeeService::class)->archiveEmployee($emp);
        if ($this->editingEmployeeId === $employeeId) {
            $this->editingEmployeeId = null;
        }
        $this->dispatch('toast', message: "Karyawan '{$emp->name}' dinonaktifkan secara aman (riwayat tetap tersimpan).", type: 'info');
    }

    public function createBoronganBatch(): void
    {
        abort_unless(Auth::user()?->isOwner(), 403);
        $period = $this->loadPeriod();
        if ($period->isLocked()) {
            $this->dispatch('toast', message: 'Periode telah dikunci/diarsipkan.', type: 'error');
            return;
        }

        $this->validate([
            'newBatchDateLabel' => ['required', 'string', 'max:50'],
            'newBatchDate' => ['nullable', 'date'],
            'newBatchRawMaterialKg' => ['nullable', 'numeric', 'min:0'],
            'newBatchRatePerKg' => ['nullable', 'numeric', 'min:0'],
        ], [
            'newBatchDateLabel.required' => 'Label tanggal batch wajib diisi (contoh: 2 Nop).',
        ]);

        app(PayrollBoronganService::class)->createBatch($period, [
            'date_label' => $this->newBatchDateLabel,
            'transaction_date' => $this->newBatchDate !== '' ? $this->newBatchDate : null,
            'raw_material_kg' => $this->newBatchRawMaterialKg !== '' ? $this->newBatchRawMaterialKg : null,
            'rate_per_kg' => $this->newBatchRatePerKg !== '' ? $this->newBatchRatePerKg : $period->trimming_rate_per_kg,
        ]);

        $this->reset(['newBatchDateLabel', 'newBatchDate', 'newBatchRawMaterialKg']);
        $this->showBatchModal = false;
        $this->broadcastPayrollStructure($period, 'batch_created');
        $this->dispatch('toast', message: 'Batch borongan baru berhasil ditambahkan.', type: 'success');
    }

    public function deleteBoronganBatch(int $batchId): void
    {
        abort_unless(Auth::user()?->isOwner(), 403);
        $period = $this->loadPeriod();
        if ($period->isLocked()) {
            $this->dispatch('toast', message: 'Periode telah dikunci/diarsipkan.', type: 'error');
            return;
        }

        $batch = PayrollBoronganBatch::where('payroll_period_id', $period->id)->findOrFail($batchId);
        app(PayrollBoronganService::class)->deleteBatch($batch);
        $this->broadcastPayrollStructure($period, 'batch_deleted');
        $this->dispatch('toast', message: 'Batch borongan berhasil dihapus.', type: 'info');
    }

    public function recalculateAll(): void
    {
        abort_unless(Auth::user()?->isOwner(), 403);
        $period = $this->loadPeriod();
        app(PayrollCalculationService::class)->recalculatePeriod($period);
        $this->broadcastPayrollStructure($period, 'recalculated');
        $this->dispatch('toast', message: 'Seluruh kalkulasi Payroll berhasil dihitung ulang.', type: 'success');
    }

    public function render()
    {
        $period = $this->loadPeriod();
        $absensiData = app(PayrollAttendanceService::class)->getWorksheetData($period);
        $boronganData = app(PayrollBoronganService::class)->getWorksheetData($period);
        $payrollData = app(PayrollCalculationService::class)->getWorksheetData($period);
        $thrData = app(PayrollThrService::class)->getWorksheetData($period);
        $externalAudit = app(PayrollFormulaParityEngine::class)->evaluateExternalDependencyState($period);

        $masterEmployees = PayrollEmployee::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        // Ensure default 3 worker columns appear in exact Excel order: B Har, B Katri, Tika
        $defaultWorkers = ['B Har', 'B Katri', 'Tika'];
        $existingWorkers = $boronganData['summaries']->pluck('worker_name')->values()->all();
        $boronganWorkers = array_values(array_unique(array_merge($defaultWorkers, $existingWorkers)));

        // Build 1:1 Excel slot maps (original employee slots + 35 additional empty rows)
        $stafRecordsBySlot = $payrollData['records']
            ->where('employee_group', 'staf')
            ->keyBy('row_order');
        $opsRecordsBySlot = $payrollData['records']
            ->where('employee_group', '!=', 'staf')
            ->keyBy('row_order');
        $attBySlot = $absensiData['attendances']->keyBy('row_order');
        $thrBySlot = $thrData['records']->keyBy('row_order');

        // Employee tables always expose 35 editable slots. Empty rows stay blank until
        // edited; saveBatch materializes them into payroll_employees and the period tables.
        // - Absensi (headers 1..2): slots 1..35 -> Rows 3..37 (Total on Row 38)
        // - Payroll (header 1, Staf 2..5, Ops 6..40): 35 Ops slots + 4 Staf rows (Total follows)
        // - THR (header 1): slots 1..35 -> Rows 2..36 (Total on Row 37)
        // - Borongan (rate 1, headers 2..3): batch slots 1..32 -> Rows 4..35 (Summary on Rows 36..40)
        $maxAbsensiSlot = max(35, (int) ($attBySlot->keys()->max() ?? 0));
        $maxPayrollOpsSlot = max(35, (int) ($opsRecordsBySlot->keys()->max() ?? 0));
        $maxThrSlot = max(35, (int) ($thrBySlot->keys()->max() ?? 0));
        $maxStafSlot = max(4, (int) ($stafRecordsBySlot->keys()->max() ?? 0));

        $batchesBySlot = [];
        $fallbackNext = 1;
        foreach ($boronganData['batches'] as $batch) {
            $slotIdx = (int) $batch->sort_order > 0 ? (int) $batch->sort_order : $fallbackNext++;
            while (isset($batchesBySlot[$slotIdx])) {
                $slotIdx++;
            }
            $batchesBySlot[$slotIdx] = $batch;
        }
        $maxBoronganSlot = max(32, $batchesBySlot !== [] ? max(array_keys($batchesBySlot)) : 0);

        return view('livewire.payroll-workspace', [
            'period' => $period,
            'absensiData' => $absensiData,
            'boronganData' => $boronganData,
            'boronganWorkers' => $boronganWorkers,
            'payrollData' => $payrollData,
            'thrData' => $thrData,
            'externalAudit' => $externalAudit,
            'masterEmployees' => $masterEmployees,
            'stafRecordsBySlot' => $stafRecordsBySlot,
            'opsRecordsBySlot' => $opsRecordsBySlot,
            'attBySlot' => $attBySlot,
            'thrBySlot' => $thrBySlot,
            'maxAbsensiSlot' => $maxAbsensiSlot,
            'maxPayrollOpsSlot' => $maxPayrollOpsSlot,
            'maxThrSlot' => $maxThrSlot,
            'maxStafSlot' => $maxStafSlot,
            'batchesBySlot' => $batchesBySlot,
            'maxBoronganSlot' => $maxBoronganSlot,
            'isLocked' => $period->isLocked(),
            'collabVersions' => Cache::get($this->payrollVersionMapCacheKey($period->id), []),
        ]);
    }

    private function authorizeOwner(): void
    {
        $user = Auth::user();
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

    private function loadPeriod(): PayrollPeriod
    {
        return PayrollPeriod::with(['operationalYear', 'monthlyWorkspace'])
            ->findOrFail($this->periodId);
    }

    private function broadcastPayrollStructure(PayrollPeriod $period, string $action): void
    {
        \App\Support\RealtimeBroadcaster::toOthers(new PayrollPeriodUpdated(
            periodId: $period->id,
            tab: $this->activeTab,
            action: $action,
            appliedChanges: [],
            versions: [],
            editor: PayrollPeriodUpdated::editorFromUser(Auth::user()),
            savedAt: now()->format('H:i:s'),
        ));
    }

    private function payrollVersionCacheKey(int $periodId, string $collabKey): string
    {
        return 'payroll_collab_ver:' . $periodId . ':' . sha1($collabKey);
    }

    private function payrollVersionMapCacheKey(int $periodId): string
    {
        return 'payroll_collab_ver_map:' . $periodId;
    }

    private function parseDecimalOrNull(mixed $val): ?float
    {
        if ($val === null) {
            return null;
        }
        $str = trim((string) $val);
        if ($str === '') {
            return null;
        }
        $clean = str_replace(['Rp', 'rp', ' '], '', $str);
        if (str_contains($clean, '.') && str_contains($clean, ',')) {
            $clean = str_replace('.', '', $clean);
            $clean = str_replace(',', '.', $clean);
        } elseif (str_contains($clean, ',') && !str_contains($clean, '.')) {
            $clean = str_replace(',', '.', $clean);
        }
        if (!is_numeric($clean)) {
            throw new InvalidArgumentException("Nilai angka tidak valid: {$str}");
        }

        return (float) $clean;
    }
}
