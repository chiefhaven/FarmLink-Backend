<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Topic extends Model
{
    /** @use HasFactory<\Database\Factories\TopicFactory> */
    use HasFactory, HasUuids;

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'title',
        'body',
        'produce_id',
        'image_url',
    ];

    public function subTopics()
    {
        return $this->hasMany(SubTopic::class,'topic_id');
    }

    public function produce()
    {
        return $this->belongsTo(Produce::class);
    }
}
