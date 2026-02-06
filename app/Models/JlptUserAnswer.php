<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JlptUserAnswer extends Model
{
    use HasFactory;

    protected $fillable = [
        'exam_session_id',
        'question_id',
        'option_id',
        'is_correct',
    ];

    protected $casts = [
        'is_correct' => 'boolean',
    ];

    public function session()
    {
        return $this->belongsTo(JlptExamSession::class, 'exam_session_id');
    }

    public function question()
    {
        return $this->belongsTo(JlptQuestion::class, 'question_id');
    }

    public function option()
    {
        return $this->belongsTo(JlptOption::class, 'option_id');
    }
}
