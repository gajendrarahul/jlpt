<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JlptQuestion extends Model
{
    use HasFactory;

    protected $fillable = [
        'level',
        'section',
        'content',
        'marks',
        'media_url',
        'exam_group',
    ];

    public function options()
    {
        return $this->hasMany(JlptOption::class, 'question_id');
    }

    public function userAnswers()
    {
        return $this->hasMany(JlptUserAnswer::class, 'question_id');
    }
}
