<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollThrRecord extends Model
{
    protected $fillable = [
        'payroll_period_id',
        'employee_id',
        'row_order',
        'base_salary',
        'service_months',
        'month_note',
        'thr_amount',
        'payment_status',
        'paid_at',
        'payment_method',
        'payment_reference',
        'notes',
    ];

    protected $casts = [
        'row_order' => 'integer',
        'base_salary' => 'decimal:2',
        'service_months' => 'integer',
        'thr_amount' => 'decimal:2',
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
