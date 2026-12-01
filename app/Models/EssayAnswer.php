<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EssayAnswer extends Model
{
    protected $fillable = [
        'essay_question_id',
        'student_id',
        'answer_text',
    ];

    public function question(): BelongsTo
    {
        return $this->belongsTo(EssayQuestion::class, 'essay_question_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }
}
