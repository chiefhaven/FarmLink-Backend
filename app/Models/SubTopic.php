<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubTopic extends Model
{
    /** @use HasFactory<\Database\Factories\LessonsFactory> */
    use HasFactory;

    protected $keyType = 'string';
    public $incrementing = false;
    protected $table = 'sub_topics';

    // 🔹 Mass assignable fields
    protected $fillable = [ 
        'topic_id',
        'title',
        'content',
        'video_url',
        'order',
    ];

    public function topic()
    {
        return $this->belongsTo(Topic::class);
    }
}
