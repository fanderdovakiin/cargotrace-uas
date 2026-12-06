<?php

namespace Database\Factories;

use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

class LocationFactory extends Factory
{
    protected $model = Location::class;

    public function definition(): array
    {
        $cities = [
            ['code' => 'JKT', 'city' => 'Jakarta', 'province' => 'DKI Jakarta', 'lat' => -6.2088, 'lng' => 106.8456],
            ['code' => 'SBY', 'city' => 'Surabaya', 'province' => 'Jawa Timur', 'lat' => -7.2575, 'lng' => 112.7521],
            ['code' => 'BDG', 'city' => 'Bandung', 'province' => 'Jawa Barat', 'lat' => -6.9175, 'lng' => 107.6191],
            ['code' => 'MDN', 'city' => 'Medan', 'province' => 'Sumatera Utara', 'lat' => 3.5952, 'lng' => 98.6722],
            ['code' => 'SMG', 'city' => 'Semarang', 'province' => 'Jawa Tengah', 'lat' => -6.9667, 'lng' => 110.4167],
            ['code' => 'MKS', 'city' => 'Makassar', 'province' => 'Sulawesi Selatan', 'lat' => -5.1477, 'lng' => 119.4327],
            ['code' => 'PLB', 'city' => 'Palembang', 'province' => 'Sumatera Selatan', 'lat' => -2.9761, 'lng' => 104.7754],
            ['code' => 'DPS', 'city' => 'Denpasar', 'province' => 'Bali', 'lat' => -8.6705, 'lng' => 115.2126],
        ];

        $random = fake()->randomElement($cities);

        return [
            'code' => $random['code'].fake()->numberBetween(1, 99),
            'city' => $random['city'],
            'province' => $random['province'],
            'type' => fake()->randomElement(['city', 'port', 'airport', 'warehouse']),
            'latitude' => $random['lat'] + fake()->randomFloat(4, -0.1, 0.1),
            'longitude' => $random['lng'] + fake()->randomFloat(4, -0.1, 0.1),
        ];
    }
}
