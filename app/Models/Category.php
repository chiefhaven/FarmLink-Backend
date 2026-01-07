<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Category extends Model
{
    use HasUuids;
    protected $keyType = 'string';
    public $incrementing = false;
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
