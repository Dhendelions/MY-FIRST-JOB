<?php

namespace App\Services;

use App\Models\CompanyActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class ActivityLogger
{
    /**
     * Keys that must never be recorded in properties or audit logs.
     */
    protected const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'remember_token',
        'token',
        'secret',
        'api_key',
        'auth_token',
        'base_salary',
        'reference_base_salary',
        'net_salary',
        'gross_salary',
        'thr_amount',
        'paid_wage',
        'pending_wage',
        'total_payable_wage',
        'total_gross_wage',
        'difference_wage',
        'wage_rupiah',
        'bonus',
        'staff_allowance',
        'daily_allowance',
        'fixed_allowance',
    ];

    /**
     * Record a sensitive Payroll action in the company activity log without exposing
     * confidential salary, wage, bonus, or THR monetary amounts.
     */
    public static function logPayrollAction(
        string $action,
        string $description,
        ?Model $resource = null,
        array $metadata = [],
        ?User $actor = null
    ): CompanyActivityLog {
        $safeMetadata = [];
        $allowedKeys = ['year', 'month', 'period_id', 'employee_id', 'employee_name', 'changed_fields', 'payment_status', 'count', 'format', 'worker_name', 'day_number', 'resource_type', 'resource_id'];
        $safeMetadata['module'] = 'payroll';
        foreach ($allowedKeys as $k) {
            if (array_key_exists($k, $metadata)) {
                $safeMetadata[$k] = $metadata[$k];
            }
        }

        return static::log($action, $description, $resource, $safeMetadata, $actor);
    }

    /**
     * Log a company activity event.
     */
    public static function log(
        string $action,
        string $description,
        ?Model $resource = null,
        array $properties = [],
        ?User $actor = null
    ): CompanyActivityLog {
        $actorUser = $actor ?? Auth::user();

        $safeProperties = static::sanitize($properties);

        return CompanyActivityLog::create([
            'user_id' => $actorUser?->id,
            'user_name' => $actorUser?->name ?? 'Sistem',
            'action' => $action,
            'resource_type' => $resource ? class_basename($resource) : ($properties['resource_type'] ?? null),
            'resource_id' => $resource ? (string) $resource->getKey() : (isset($properties['resource_id']) ? (string)$properties['resource_id'] : null),
            'description' => $description,
            'properties' => !empty($safeProperties) ? $safeProperties : null,
            'created_at' => now('Asia/Jakarta'),
        ]);
    }

    /**
     * Sanitize properties array, recursively stripping passwords, hashes, and secrets.
     */
    public static function sanitize(array $data): array
    {
        $sanitized = [];

        foreach ($data as $key => $value) {
            $lowerKey = strtolower((string)$key);

            $isSensitive = false;
            foreach (static::SENSITIVE_KEYS as $sensitive) {
                if (str_contains($lowerKey, $sensitive)) {
                    $isSensitive = true;
                    break;
                }
            }

            if ($isSensitive) {
                $sanitized[$key] = '[REDACTED]';
                continue;
            }

            if (is_array($value)) {
                $sanitized[$key] = static::sanitize($value);
            } else {
                $sanitized[$key] = $value;
            }
        }

        return $sanitized;
    }
}

