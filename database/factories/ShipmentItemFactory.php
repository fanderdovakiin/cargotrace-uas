<?php

namespace Database\Factories;

use App\Models\Shipment;
use App\Models\ShipmentItem;
use Illuminate\Database\Eloquent\Factories\Factory;

class ShipmentItemFactory extends Factory
{
    protected $model = ShipmentItem::class;

    public function definition(): array
    {
        $items = [
            ['name' => 'Elektronik', 'desc' => 'Laptop dan aksesori', 'unit' => 'box', 'weight' => 2.5],
            ['name' => 'Pakaian', 'desc' => 'Pakaian musim dingin', 'unit' => 'karton', 'weight' => 5.0],
            ['name' => 'Buku', 'desc' => 'Buku teks dan novel', 'unit' => 'karton', 'weight' => 15.0],
            ['name' => 'Peralatan Dapur', 'desc' => 'Panci dan peralatan masak', 'unit' => 'box', 'weight' => 3.5],
            ['name' => 'Mainan Anak', 'desc' => 'Mainan edukasi', 'unit' => 'box', 'weight' => 1.5],
            ['name' => 'Dokumen', 'desc' => 'Dokumen bisnis penting', 'unit' => 'amplop', 'weight' => 0.5],
            ['name' => 'Spare Parts', 'desc' => 'Onderdil kendaraan', 'unit' => 'box', 'weight' => 8.0],
            ['name' => 'Makanan Kering', 'desc' => 'Makanan kemasan', 'unit' => 'karton', 'weight' => 4.0],
        ];

        $item = fake()->randomElement($items);

        return [
            'shipment_id' => Shipment::factory(),
            'item_name' => $item['name'],
            'item_description' => $item['desc'],
            'quantity' => fake()->numberBetween(1, 10),
            'weight_kg' => $item['weight'],
            'unit' => $item['unit'],
        ];
    }
}
