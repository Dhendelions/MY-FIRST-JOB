<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayrollBoronganBatch extends Model
{
    protected $fillable = [
        'payroll_period_id',
        'date_label',
        'transaction_date',
        'raw_material_kg',
        'total_assigned_bahan_kg',
        'total_yield_hasil_kg',
        'assigned_percentage',
        'yield_percentage',
        'rate_per_kg',
        'total_rupiah',
        'sort_order',
    ];

    protected $casts = [
        'transaction_date' => 'date',
        'raw_material_kg' => 'decimal:2',
        'total_assigned_bahan_kg' => 'decimal:2',
        'total_yield_hasil_kg' => 'decimal:2',
        'assigned_percentage' => 'decimal:2',
        'yield_percentage' => 'decimal:2',
        'rate_per_kg' => 'decimal:2',
        'total_rupiah' => 'decimal:2',
        'sort_order' => 'integer',
    ];

    public function period(): BelongsTo
    {
        return $this->belongsTo(PayrollPeriod::class, 'payroll_period_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PayrollBoronganItem::class, 'borongan_batch_id');
    }

    public function recalculateTotals(): void
    {
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->get();
        $evaluated = app(\App\Services\Payroll\PayrollFormulaParityEngine::class)
            ->evaluateBoronganBatch($this->raw_material_kg, $this->rate_per_kg, $items);

        $this->total_assigned_bahan_kg = $evaluated['total_assigned_bahan_kg'];
        $this->total_yield_hasil_kg = $evaluated['total_yield_hasil_kg'];
        $this->assigned_percentage = $evaluated['assigned_percentage'];
        $this->yield_percentage = $evaluated['yield_percentage'];
        $this->total_rupiah = $evaluated['total_rupiah'];
        $this->save();
    }
}
