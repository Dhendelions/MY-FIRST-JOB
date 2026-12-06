<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollRecord extends Model
{
    public const PAYMENT_UNPAID = 'unpaid';
    public const PAYMENT_PENDING = 'pending';
    public const PAYMENT_PAID = 'paid';

    protected $fillable = [
        'payroll_period_id',
        'employee_id',
        'row_order',
        'employee_group',
        'base_salary',
        'reference_base_salary',
        'salary_variance',
        'bonus',
        'duty_bongkar',
        'duty_muat',
        'duty_lembur',
        'duty_overtime',
        'absence_deduction',
        'allowances_total',
        'staff_allowance',
        'staff_total_salary',
        'daily_allowance_factor',
        'gross_salary',
        'net_salary',
        'month_note',
        'absensi_note',
        'rate_per_calendar_day',
        'rate_per_calendar_day_net',
        'rate_per_work_day',
        'rate_per_work_day_net',
        'adjusted_daily_rate',
        'payment_status',
        'paid_at',
        'payment_method',
        'payment_reference',
        'notes',
    ];

    protected $casts = [
        'row_order' => 'integer',
        'base_salary' => 'decimal:2',
        'reference_base_salary' => 'decimal:2',
        'salary_variance' => 'decimal:2',
        'bonus' => 'decimal:2',
        'duty_bongkar' => 'decimal:2',
        'duty_muat' => 'decimal:2',
        'duty_lembur' => 'decimal:2',
        'duty_overtime' => 'decimal:2',
        'absence_deduction' => 'decimal:2',
        'allowances_total' => 'decimal:2',
        'staff_allowance' => 'decimal:2',
        'staff_total_salary' => 'decimal:2',
        'daily_allowance_factor' => 'decimal:2',
        'gross_salary' => 'decimal:2',
        'net_salary' => 'decimal:2',
        'rate_per_calendar_day' => 'decimal:2',
        'rate_per_calendar_day_net' => 'decimal:2',
        'rate_per_work_day' => 'decimal:2',
        'rate_per_work_day_net' => 'decimal:2',
        'adjusted_daily_rate' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saved(function () {
            \App\Services\CompanyAnalyticsService::invalidateCache();
        });

        static::deleted(function () {
            \App\Services\CompanyAnalyticsService::invalidateCache();
        });
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(PayrollPeriod::class, 'payroll_period_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(PayrollEmployee::class, 'employee_id')->withTrashed();
    }
}
