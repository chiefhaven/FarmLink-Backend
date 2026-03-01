<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseSupplies extends Model
{
    /** @use HasFactory<\Database\Factories\PurchaseSuppliesFactory> */
    use HasFactory;

    protected $fillable = [
        'buyer_supplier_id',
        'item_name',
        'quantity',
        'unit_price',
        'total_price',
        'unit_of_measure',
    ];

    public function buyer_supplier()
    {
        return $this->belongsTo(BuyerSupplier::class);
    }

}
