<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PayrollEmployee extends Model
{
    use SoftDeletes;

    public const ROLE_STAF = 'staf';
    public const ROLE_OPERASIONAL = 'operasional';
    public const ROLE_BORONGAN = 'borongan';

    protected $fillable = [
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

    protected $casts = [
        'base_salary' => 'decimal:2',
        'reference_base_salary' => 'decimal:2',
        'daily_allowance' => 'decimal:2',
        'fixed_allowance' => 'decimal:2',
        'staff_allowance' => 'decimal:2',
        'default_bonus' => 'decimal:2',
        'eligible_for_thr' => 'boolean',
        'is_active' => 'boolean',
        'join_date' => 'date',
        'sort_order' => 'integer',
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

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function payrollRecords(): HasMany
    {
        return $this->hasMany(PayrollRecord::class, 'employee_id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(PayrollAttendance::class, 'employee_id');
    }

    public function thrRecords(): HasMany
    {
        return $this->hasMany(PayrollThrRecord::class, 'employee_id');
    }

    public function boronganItems(): HasMany
    {
        return $this->hasMany(PayrollBoronganItem::class, 'employee_id');
    }

    public function boronganSummaries(): HasMany
    {
        return $this->hasMany(PayrollBoronganSummary::class, 'employee_id');
    }
}
