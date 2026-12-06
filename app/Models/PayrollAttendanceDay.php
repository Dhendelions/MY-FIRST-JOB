<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollAttendanceDay extends Model
{
    protected $fillable = [
        'payroll_attendance_id',
        'day_number',
        'date',
        'bongkar',
        'muat',
        'lembur',
        'overtime',
        'absen',
    ];

    protected $casts = [
        'day_number' => 'integer',
        'date' => 'date',
        'bongkar' => 'integer',
        'muat' => 'integer',
        'lembur' => 'integer',
        'overtime' => 'integer',
        'absen' => 'integer',
    ];

    public function attendance(): BelongsTo
    {
        return $this->belongsTo(PayrollAttendance::class, 'payroll_attendance_id');
    }
}
