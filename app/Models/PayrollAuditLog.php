<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollAuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'payroll_period_id',
        'user_id',
        'user_name',
        'action',
        'entity_type',
        'entity_id',
        'old_values',
        'new_values',
        'description',
        'ip_address',
        'created_at',
    ];

    protected $casts = [
        'old_values' => 'json',
        'new_values' => 'json',
        'created_at' => 'datetime',
    ];

    public function period(): BelongsTo
    {
        return $this->belongsTo(PayrollPeriod::class, 'payroll_period_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public static function record(
        int $periodId,
        string $action,
        string $entityType,
        ?int $entityId,
        string $description,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?User $user = null
    ): self {
        $user = $user ?? auth()->user();
        $auditLog = self::create([
            'payroll_period_id' => $periodId,
            'user_id' => $user?->id,
            'user_name' => $user?->name ?? 'System',
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'description' => $description,
            'ip_address' => request()->ip(),
            'created_at' => now(),
        ]);

        $companyAction = match ($action) {
            'thr_record_updated' => 'payroll_thr_record_updated',
            'employees_assigned' => 'payroll_employees_assigned',
            default => str_starts_with($action, 'payroll_') ? $action : 'payroll_' . $action,
        };
        $metadata = [
            'period_id' => $periodId,
            'resource_type' => class_basename($entityType),
            'resource_id' => $entityId,
            'changed_fields' => array_keys($newValues ?? []),
        ];
        if (isset($newValues['employee_ids']) && is_array($newValues['employee_ids'])) {
            $metadata['count'] = count($newValues['employee_ids']);
        }

        \App\Services\ActivityLogger::logPayrollAction(
            $companyAction,
            $description,
            null,
            $metadata,
            $user
        );

        return $auditLog;
    }
}
