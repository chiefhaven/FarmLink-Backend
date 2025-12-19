<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $table = 'categories';
    protected $with=['produces'];
    //
    protected $fillable=[
        'name',
        'description',  
    ];

    public function produces()
    {
        return $this->hasMany(Produce::class, 'category_id','id');
    }
}
