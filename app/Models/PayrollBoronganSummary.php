<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollBoronganSummary extends Model
{
    protected $fillable = [
        'payroll_period_id',
        'worker_name',
        'employee_id',
        'total_rm_kg',
        'total_hasil_kg',
        'total_gross_wage',
        'average_yield_percentage',
        'pending_wage',
        'total_payable_wage',
        'paid_wage',
        'difference_wage',
        'payment_status',
        'paid_at',
    ];

    protected $casts = [
        'total_rm_kg' => 'decimal:2',
        'total_hasil_kg' => 'decimal:2',
        'total_gross_wage' => 'decimal:2',
        'average_yield_percentage' => 'decimal:2',
        'pending_wage' => 'decimal:2',
        'total_payable_wage' => 'decimal:2',
        'paid_wage' => 'decimal:2',
        'difference_wage' => 'decimal:2',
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
