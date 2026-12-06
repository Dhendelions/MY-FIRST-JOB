<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayrollAttendance extends Model
{
    protected $fillable = [
        'payroll_period_id',
        'employee_id',
        'row_order',
        'total_bongkar',
        'total_muat',
        'total_lembur',
        'total_overtime',
        'total_absen',
        'net_productivity',
        'previous_accumulated_absen',
        'grand_total_absen',
        'notes',
    ];

    protected $casts = [
        'row_order' => 'integer',
        'total_bongkar' => 'integer',
        'total_muat' => 'integer',
        'total_lembur' => 'integer',
        'total_overtime' => 'integer',
        'total_absen' => 'integer',
        'net_productivity' => 'integer',
        'previous_accumulated_absen' => 'integer',
        'grand_total_absen' => 'integer',
    ];

    public function period(): BelongsTo
    {
        return $this->belongsTo(PayrollPeriod::class, 'payroll_period_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(PayrollEmployee::class, 'employee_id')->withTrashed();
    }

    public function days(): HasMany
    {
        return $this->hasMany(PayrollAttendanceDay::class, 'payroll_attendance_id')->orderBy('day_number');
    }

    public function recalculateTotals(): void
    {
        $days = $this->relationLoaded('days') ? $this->days : $this->days()->get();
        $evaluated = app(\App\Services\Payroll\PayrollFormulaParityEngine::class)
            ->evaluateAttendanceRow($days, $this->previous_accumulated_absen);

        $this->total_bongkar = $evaluated['total_bongkar'];
        $this->total_muat = $evaluated['total_muat'];
        $this->total_lembur = $evaluated['total_lembur'];
        $this->total_overtime = $evaluated['total_overtime'];
        $this->total_absen = $evaluated['total_absen'];
        $this->net_productivity = $evaluated['net_productivity'];
        $this->grand_total_absen = $evaluated['grand_total_absen'];
        $this->save();
    }
}
