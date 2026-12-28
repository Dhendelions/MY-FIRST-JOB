<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MealAllowanceEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'monthly_workspace_id',
        'meal_allowance_table_id',
        'row_number',
        'purchase_date',
        'item_name',
        'quantity_kg',
        'price',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'row_number' => 'integer',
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

    public function mealAllowanceTable(): BelongsTo
    {
        return $this->belongsTo(MealAllowanceTable::class, 'meal_allowance_table_id');
    }
}
