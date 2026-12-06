<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollBoronganItem extends Model
{
    protected $fillable = [
        'borongan_batch_id',
        'worker_name',
        'employee_id',
        'raw_material_kg',
        'fillet_yield_kg',
        'rate_per_kg',
        'wage_rupiah',
        'average_kg',
        'yield_percentage',
    ];

    protected $casts = [
        'raw_material_kg' => 'decimal:2',
        'fillet_yield_kg' => 'decimal:2',
        'rate_per_kg' => 'decimal:2',
        'wage_rupiah' => 'decimal:2',
        'average_kg' => 'decimal:2',
        'yield_percentage' => 'decimal:2',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(PayrollBoronganBatch::class, 'borongan_batch_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(PayrollEmployee::class, 'employee_id')->withTrashed();
    }
}
