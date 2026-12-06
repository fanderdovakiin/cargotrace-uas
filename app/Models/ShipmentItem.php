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
        'item_description',
        'quantity',
        'weight_kg',
        'unit',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'weight_kg' => 'float',
        ];
    }

    /* ------------------------------ Relations ------------------------------ */

    /**
     * Item belongs to a shipment.
     */
    public function shipment()
    {
        return $this->belongsTo(Shipment::class);
    }

    /* ------------------------------ Business Logic ------------------------------ */

    /**
     * Calculate total weight for this item (quantity * weight_kg).
     */
    public function totalWeight(): float
    {
        return $this->quantity * $this->weight_kg;
    }

    /**
     * Display unit with fallback.
     */
    public function displayUnit(): string
    {
        return $this->unit ?: 'unit';
    }
}
