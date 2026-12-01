<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    protected $fillable = [
        'logbook_id',
        'student_id',
        'status',
        'time_in',
        'time_out',
        'note',
    ];

    public function logbook(): BelongsTo
    {
        return $this->belongsTo(AttendanceLogbook::class, 'logbook_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }
}
