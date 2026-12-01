<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendanceLogbook extends Model
{
    protected $fillable = [
        'classroom_id',
        'teacher_id',
        'meeting_title',
        'material',
        'meeting_at',
        'start_time',
        'end_time',
    ];

    protected $casts = [
        'meeting_at' => 'datetime',
    ];

    /**
     * Hitung durasi mengajar guru dalam Jam (misal: 08:00 ke 10:00 = 2 jam) untuk kalkulasi honor
     */
    public function getDurationHoursAttribute(): float
    {
        if (!$this->start_time || !$this->end_time) {
            return 0.0;
        }

        try {
            $start = \Carbon\Carbon::createFromFormat('H:i', substr($this->start_time, 0, 5));
            $end   = \Carbon\Carbon::createFromFormat('H:i', substr($this->end_time, 0, 5));
            if ($end->lessThan($start)) {
                $end->addDay();
            }
            return round($start->diffInMinutes($end) / 60, 1);
        } catch (\Exception $e) {
            return 0.0;
        }
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'logbook_id');
    }
}
