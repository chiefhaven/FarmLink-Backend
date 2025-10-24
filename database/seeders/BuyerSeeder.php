<?php

namespace Database\Seeders;

use App\Models\Buyer;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class BuyerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $buyers = [
            [
                'name' => 'Lilongwe Agro Traders',
                'contact' => '+265991234567',
                'address' => 'Lilongwe Central Market',
                'preferred_crops' => 'Maize,Rice',
                'latitude' => -13.9626,
                'longitude' => 33.7741,
            ],
            [
                'name' => 'Blantyre Crop Buyers',
                'contact' => '+265998765432',
                'address' => 'Blantyre Market',
                'preferred_crops' => 'Maize,Tobacco',
                'latitude' => -15.7861,
                'longitude' => 35.0058,
            ],
            [
                'name' => 'Mzuzu Grain Center',
                'contact' => '+265995112233',
                'address' => 'Mzuzu Market',
                'preferred_crops' => 'Maize,Beans',
                'latitude' => -11.4467,
                'longitude' => 34.0170,
            ],
        ];

        foreach ($buyers as $b) {
            Buyer::create($b);
        }
    }
}


