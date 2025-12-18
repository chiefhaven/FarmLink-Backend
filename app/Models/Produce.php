<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Produce extends Model
{
    /** @use HasFactory<\Database\Factories\ProduceFactory> */
    use HasFactory;
    protected $table = 'produce';

    protected $fillable = ['name', 'unit'];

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
        return $this->hasOne(Category::class, 'id','category_id');
    }
}
