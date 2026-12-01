<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EssayQuestion extends Model
{
    protected $fillable = [
        'essay_assignment_id',
        'question_text',
        'order',
    ];

    public function essayAssignment(): BelongsTo
    {
        return $this->belongsTo(EssayAssignment::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(EssayAnswer::class, 'essay_question_id');
    }

    /**
     * Ambil jawaban dari siswa tertentu
     */
    public function answerBy(int $studentId): ?EssayAnswer
    {
        return $this->answers()->where('student_id', $studentId)->first();
    }
}
