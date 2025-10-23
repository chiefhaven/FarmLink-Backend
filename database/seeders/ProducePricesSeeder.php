<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProducePricesSeeder extends Seeder
{
    public function run(): void
    {
        $maizeId = DB::table('produce')->where('name', 'Maize')->first()->id;

        $markets = ['Lilongwe Central Market', 'Blantyre Market', 'Mzuzu Market', 'Kasungu Market', 'Zomba Market'];
        $dates = ['2025-05-01','2025-06-01','2025-07-01','2025-08-01','2025-09-01','2025-10-01'];

        $basePrice = 190;
        $data = [];

        foreach ($dates as $date) {
            foreach ($markets as $market) {
                $price = $basePrice + rand(-10, 15);
                $data[] = [
                    'produce_id' => $maizeId,
                    'market' => $market,
                    'price' => $price,
                    'price_date' => $date,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            $basePrice += rand(2, 8);
        }

        DB::table('produce_prices')->insert($data);
    }
}
