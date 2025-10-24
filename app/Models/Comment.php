<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Comment extends Model
{
    /** @use HasFactory<\Database\Factories\CommentFactory> */
    use HasFactory;

    protected $fillable = [
        'expert_question_id',
        'user_id',
        'content',
    ];

    public function expertQuestion()
    {
        return $this->belongsTo(ExpertQuestion::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
