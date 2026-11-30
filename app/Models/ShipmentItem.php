<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ShipmentItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'shipment_id',
        'item_name',
        'sku',
        'quantity',
        'weight_kg',
        'declared_value',
        'hs_code',
    ];

    protected $casts = [
        'weight_kg' => 'float',
        'declared_value' => 'float',
        'quantity' => 'integer',
    ];

    public function shipment()
    {
        return $this->belongsTo(Shipment::class);
    }
}
