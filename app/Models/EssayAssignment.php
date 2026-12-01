<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EssayAssignment extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'classroom_id',
        'teacher_id',
        'title',
        'description',
        'max_score',
        'deadline_at',
        'is_published',
    ];

    protected $casts = [
        'deadline_at' => 'datetime',
        'is_published' => 'boolean',
    ];

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(EssayQuestion::class)->orderBy('order');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(EssaySubmission::class);
    }

    /**
     * Cek apakah siswa sudah submit
     */
    public function submissionBy(int $studentId): ?EssaySubmission
    {
        return $this->submissions()->where('student_id', $studentId)->first();
    }
}
