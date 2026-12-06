<?php

namespace App\Services\Payroll;

use App\Models\PayrollEmployee;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Manages Payroll Employee Master Data and Compensation Settings.
 *
 * Modifying employee master data only affects future period assignments;
 * historical PayrollRecord and PayrollThrRecord snapshots remain unchanged.
 */
class PayrollEmployeeService
{
    public function list(bool $onlyActive = false, ?string $roleType = null): Collection
    {
        $query = PayrollEmployee::query()
            ->orderBy('sort_order')
            ->orderBy('name');

        if ($onlyActive) {
            $query->where('is_active', true);
        }

        if ($roleType !== null && $roleType !== '') {
            $query->where('role_type', $roleType);
        }

        return $query->get();
    }

    public function create(array $data): PayrollEmployee
    {
        return DB::transaction(function () use ($data) {
            $employee = PayrollEmployee::create([
                'employee_code' => $data['employee_code'] ?? null,
                'name' => trim((string) $data['name']),
                'nik' => $data['nik'] ?? null,
                'department' => $data['department'] ?? 'Produksi',
                'role_type' => $data['role_type'] ?? PayrollEmployee::ROLE_OPERASIONAL,
                'base_salary' => $data['base_salary'] ?? 0.00,
                'reference_base_salary' => $data['reference_base_salary'] ?? 0.00,
                'daily_allowance' => $data['daily_allowance'] ?? 0.00,
                'fixed_allowance' => $data['fixed_allowance'] ?? 0.00,
                'staff_allowance' => $data['staff_allowance'] ?? 0.00,
                'default_bonus' => $data['default_bonus'] ?? 0.00,
                'eligible_for_thr' => $data['eligible_for_thr'] ?? true,
                'bank_name' => $data['bank_name'] ?? null,
                'bank_account_number' => $data['bank_account_number'] ?? null,
                'bank_account_holder' => $data['bank_account_holder'] ?? null,
                'is_active' => $data['is_active'] ?? true,
                'join_date' => $data['join_date'] ?? null,
                'sort_order' => (int) ($data['sort_order'] ?? 0),
            ]);

            ActivityLogger::logPayrollAction(
                'payroll_employee_created',
                "Master karyawan Payroll '{$employee->name}' ditambahkan.",
                $employee,
                ['employee_id' => $employee->id, 'employee_name' => $employee->name]
            );

            return $employee;
        });
    }

    /**
     * Update master employee profile or compensation settings.
     * Deliberately does NOT cascade mutations to historical PayrollRecord or PayrollThrRecord rows.
     */
    public function update(PayrollEmployee $employee, array $data): PayrollEmployee
    {
        return DB::transaction(function () use ($employee, $data) {
            $allowed = [
                'employee_code',
                'name',
                'nik',
                'department',
                'role_type',
                'base_salary',
                'reference_base_salary',
                'daily_allowance',
                'fixed_allowance',
                'staff_allowance',
                'default_bonus',
                'eligible_for_thr',
                'bank_name',
                'bank_account_number',
                'bank_account_holder',
                'is_active',
                'join_date',
                'sort_order',
            ];

            $payload = array_intersect_key($data, array_flip($allowed));
            if (isset($payload['name'])) {
                $payload['name'] = trim((string) $payload['name']);
            }

            $employee->fill($payload);
            $employee->save();

            ActivityLogger::logPayrollAction(
                'payroll_employee_updated',
                "Data master karyawan Payroll '{$employee->name}' diperbarui.",
                $employee,
                ['employee_id' => $employee->id, 'changed_fields' => array_keys($payload)]
            );

            return $employee->fresh();
        });
    }

    public function setActiveStatus(PayrollEmployee $employee, bool $isActive): PayrollEmployee
    {
        $employee->is_active = $isActive;
        $employee->save();

        return $employee->fresh();
    }

    /**
     * Non-destructive soft delete so historical records retain employee relation via withTrashed().
     */
    public function archiveEmployee(PayrollEmployee $employee): void
    {
        DB::transaction(function () use ($employee) {
            $employee->is_active = false;
            $employee->save();
            $employee->delete();

            ActivityLogger::logPayrollAction(
                'payroll_employee_archived',
                "Master karyawan Payroll '{$employee->name}' diarsipkan.",
                $employee,
                ['employee_id' => $employee->id]
            );
        });
    }
}
