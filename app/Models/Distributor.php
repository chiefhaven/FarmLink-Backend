<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Distributor extends Model
{
    //
    protected $fillable=[
        'name',
        'email',
        'phone',
        'notes',
        'selling_as',
        'longitude',  
        'latitude',
    ];
}
