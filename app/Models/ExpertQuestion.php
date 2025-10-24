<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExpertQuestion extends Model
{
    /** @use HasFactory<\Database\Factories\ExpertQuestionFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'category',
        'title',
        'question',
        'answer',
        'answered_by',
        'answered_at',
    ];

    protected $casts = [
        'answered_at' => 'datetime',
    ];

    // If linked to a user (asker)
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function comments()
    {
        return $this->hasMany(Comment::class);
    }

}
