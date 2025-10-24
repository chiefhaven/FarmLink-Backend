<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FarmingActivity extends Model
{
    /** @use HasFactory<\Database\Factories\FarmingActivityFactory> */
    use HasFactory;

    protected $fillable = [
        'produce_id',
        'activity_date',
        'title',
        'description',
    ];

    public function produce()
    {
        return $this->belongsTo(Produce::class, 'produce_id');
    }
}
