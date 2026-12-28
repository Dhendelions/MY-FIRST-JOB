<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MealAllowanceTable extends Model
{
    protected $fillable = [
        'monthly_workspace_id',
        'position',
        'row_count',
    ];

    protected $casts = [
        'monthly_workspace_id' => 'integer',
        'position' => 'integer',
        'row_count' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saved(function (): void {
            \App\Services\CompanyAnalyticsService::invalidateCache();
        });

        static::deleted(function (): void {
            \App\Services\CompanyAnalyticsService::invalidateCache();
        });
    }

    public function monthlyWorkspace(): BelongsTo
    {
        return $this->belongsTo(MonthlyWorkspace::class);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(MealAllowanceEntry::class, 'meal_allowance_table_id')
            ->orderBy('row_number');
    }
}
