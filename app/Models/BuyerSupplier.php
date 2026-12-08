<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BuyerSupplier extends Model
{
    /** @use HasFactory<\Database\Factories\BuyerSupplierFactory> */
    use HasFactory;

    protected $table = 'buyers_suppliers';

    protected $fillable = [
        'name',
        'description',
        'contact',
        'email',
        'address',
        'type',
        'is_active',
        'preferred_crops',
        'latitude',
        'longitude',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function purchases_supplies()
    {
        return $this->hasMany(PurchaseSupplies::class, 'buyer_supplier_id');
    }

    //relationship with ProducePrice
    public function producePrices(){
        return $this->hasMany(ProducePrice::class, 'buyers_suppliers_id','id');
    }

    /**
     * Helper to get Haversine distance query
     */
    public static function nearest(float $lat, float $lng, int $radiusKm = 10, string $type)
    {
        return self::selectRaw(
            "*, (
                6371 * acos(
                    cos(radians(?))
                    * cos(radians(latitude))
                    * cos(radians(longitude) - radians(?))
                    + sin(radians(?))
                    * sin(radians(latitude))
                )
            ) AS distance",
            [$lat, $lng, $lat]
        )
        ->whereIn('type', [$type, 'both'])
        ->havingRaw('distance <= ?', [$radiusKm])
        ->orderBy('distance', 'asc');
    }

}
