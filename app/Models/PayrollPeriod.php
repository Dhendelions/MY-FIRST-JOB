<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

class PayrollPeriod extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_CALCULATED = 'calculated';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_PAID = 'paid';
    public const STATUS_LOCKED = 'locked';

    protected $fillable = [
        'operational_year_id',
        'monthly_workspace_id',
        'cut_off_start_date',
        'cut_off_end_date',
        'calendar_days',
        'work_days',
        'trimming_rate_per_kg',
        'daily_allowance_constant',
        'staff_allowance_constant',
        'payroll_target_budget',
        'trimming_target_budget',
        'worksheet_configs',
        'external_dependency_status',
        'status',
        'approved_by',
        'approved_at',
        'notes',
    ];

    protected $casts = [
        'cut_off_start_date' => 'date',
        'cut_off_end_date' => 'date',
        'calendar_days' => 'integer',
        'work_days' => 'integer',
        'trimming_rate_per_kg' => 'decimal:2',
        'daily_allowance_constant' => 'decimal:2',
        'staff_allowance_constant' => 'decimal:2',
        'payroll_target_budget' => 'decimal:2',
        'trimming_target_budget' => 'decimal:2',
        'worksheet_configs' => 'array',
        'external_dependency_status' => 'array',
        'approved_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (PayrollPeriod $period) {
            if ($period->monthly_workspace_id) {
                $workspace = MonthlyWorkspace::query()->find($period->monthly_workspace_id);
                if ($workspace && $period->operational_year_id && (int) $workspace->year_id !== (int) $period->operational_year_id) {
                    throw new InvalidArgumentException(
                        'Cross-year contamination prevented: operational_year_id must match monthly_workspace.year_id.'
                    );
                }

                if ($workspace && !$period->operational_year_id) {
                    $period->operational_year_id = $workspace->year_id;
                }
            }
        });

        static::saved(function (PayrollPeriod $period) {
            \App\Services\CompanyAnalyticsService::invalidateCache($period->operational_year_id);
        });

        static::deleted(function (PayrollPeriod $period) {
            \App\Services\CompanyAnalyticsService::invalidateCache($period->operational_year_id);
        });
    }

    public function operationalYear(): BelongsTo
    {
        return $this->belongsTo(OperationalYear::class, 'operational_year_id');
    }

    public function monthlyWorkspace(): BelongsTo
    {
        return $this->belongsTo(MonthlyWorkspace::class, 'monthly_workspace_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function records(): HasMany
    {
        return $this->hasMany(PayrollRecord::class, 'payroll_period_id')->orderBy('row_order');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(PayrollAttendance::class, 'payroll_period_id')->orderBy('row_order');
    }

    public function boronganBatches(): HasMany
    {
        return $this->hasMany(PayrollBoronganBatch::class, 'payroll_period_id')->orderBy('sort_order');
    }

    public function boronganSummaries(): HasMany
    {
        return $this->hasMany(PayrollBoronganSummary::class, 'payroll_period_id');
    }

    public function thrRecords(): HasMany
    {
        return $this->hasMany(PayrollThrRecord::class, 'payroll_period_id')->orderBy('row_order');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(PayrollAuditLog::class, 'payroll_period_id')->latest('created_at');
    }

    public function isLocked(): bool
    {
        return in_array($this->status, [self::STATUS_PAID, self::STATUS_LOCKED], true)
            || (bool) $this->operationalYear?->is_archived;
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED || $this->isLocked();
    }
}
