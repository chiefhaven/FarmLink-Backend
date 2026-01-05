<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Produce extends Model
{
    /** @use HasFactory<\Database\Factories\ProduceFactory> */
    use HasFactory,HasUuids;
    protected $keyType = 'string';
    public $incrementing = false;
    protected $table = 'produce';

    protected $fillable = ['name', 'unit','category_id'];

    public function prices()
    {
        return $this->hasMany(ProducePrice::class, 'produce_id');
    }

    //relation to topics
    public function topics(){
        return $this->hasMany(Topic::class, 'produce_id');
    }

    //relation to the categories
    public function categories(){
        return $this->belongsTo(Category::class, 'category_id');
    }
}
