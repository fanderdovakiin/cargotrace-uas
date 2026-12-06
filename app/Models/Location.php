<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Location extends Model
{
    use HasFactory;

    protected $fillable = [
        'code', 'city', 'province', 'type', 'latitude', 'longitude',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function label(): string
    {
        return $this->city.' ('.$this->code.')';
    }

    public function coordinates(): array
    {
        return ['lat' => $this->latitude, 'lng' => $this->longitude];
    }
}
