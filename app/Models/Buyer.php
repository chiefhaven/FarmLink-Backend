<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Buyer extends Model
{
    use HasFactory;

    protected $table = 'buyers_suppliers';

    protected $fillable = [
        'name',
        'contact',
        'address',
        'type',
        'preferred_crops',
        'latitude',
        'longitude',
    ];

    /**
     * Helper to get Haversine distance query
     */
    public static function nearest($lat, $lng, $radiusKm = 10)
    {
        return self::selectRaw("*, (
            6371 * acos(
                cos(radians(?))
                * cos(radians(latitude))
                * cos(radians(longitude) - radians(?))
                + sin(radians(?))
                * sin(radians(latitude))
            )
        ) AS distance", [$lat, $lng, $lat])
        ->having('distance', '<=', $radiusKm)
        ->orderBy('distance', 'asc');
    }
}
