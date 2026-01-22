<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProducePrice extends Model
{
    /** @use HasFactory<\Database\Factories\ProducePriceFactory> */
    use HasFactory;

    protected $table = 'produce_prices';

    protected $fillable = ['produce_id', 'market', 'price', 'price_date','buyers_suppliers_id'];

    public function produce()
    {
        return $this->belongsTo(Produce::class, 'produce_id');
    }

    public function distributor()
    {
        return $this->belongsTo(Distributor::class);
    }
    //relationship with BuyerSupplier
    public function buyersSuppliers()
    {
        return $this->belongsTo(BuyerSupplier::class);
    }
}
