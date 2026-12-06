<?php

namespace Database\Seeders;

use App\Models\Carrier;
use Illuminate\Database\Seeder;

class CarrierSeeder extends Seeder
{
    public function run(): void
    {
        $carriers = [
            [
                'code' => 'JNE',
                'name' => 'JNE Express',
                'contact_person' => 'Customer Service JNE',
                'email' => 'cs@jne.co.id',
                'phone' => '021-2927-8888',
                'is_active' => true,
            ],
            [
                'code' => 'JNT',
                'name' => 'J&T Express',
                'contact_person' => 'J&T Customer Care',
                'email' => 'cs@jet.co.id',
                'phone' => '021-8066-1888',
                'is_active' => true,
            ],
            [
                'code' => 'TIKI',
                'name' => 'TIKI',
                'contact_person' => 'TIKI Call Center',
                'email' => 'customercare@tiki.id',
                'phone' => '1500-125',
                'is_active' => true,
            ],
            [
                'code' => 'SICEPAT',
                'name' => 'SiCepat Ekspres',
                'contact_person' => 'SiCepat CS',
                'email' => 'cs@sicepat.com',
                'phone' => '021-5020-0050',
                'is_active' => true,
            ],
            [
                'code' => 'ANTERAJA',
                'name' => 'AnterAja',
                'contact_person' => 'AnterAja Support',
                'email' => 'support@anteraja.id',
                'phone' => '021-50-91-5959',
                'is_active' => true,
            ],
            [
                'code' => 'POS',
                'name' => 'Pos Indonesia',
                'contact_person' => 'Pos Customer Service',
                'email' => 'halopos@posindonesia.co.id',
                'phone' => '1500-161',
                'is_active' => true,
            ],
            [
                'code' => 'NINJA',
                'name' => 'Ninja Xpress',
                'contact_person' => 'Ninja Support',
                'email' => 'support.id@ninjavan.co',
                'phone' => '(021) 8064-0188',
                'is_active' => true,
            ],
            [
                'code' => 'LION',
                'name' => 'Lion Parcel',
                'contact_person' => 'Lion Parcel CS',
                'email' => 'cs@lionparcel.com',
                'phone' => '021-8082-0088',
                'is_active' => true,
            ],
            [
                'code' => 'SAP',
                'name' => 'SAP Express',
                'contact_person' => 'SAP Customer Care',
                'email' => 'info@saplogistics.id',
                'phone' => '(021) 2963-3730',
                'is_active' => true,
            ],
            [
                'code' => 'IDX',
                'name' => 'ID Express',
                'contact_person' => 'ID Express Support',
                'email' => 'info@idexpress.com',
                'phone' => '(021) 2963-5555',
                'is_active' => true,
            ],
        ];

        foreach ($carriers as $carrier) {
            Carrier::create($carrier);
        }
    }
}
