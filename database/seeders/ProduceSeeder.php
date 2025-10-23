<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProduceSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('produce')->insert([
            'name' => 'Maize',
            'unit' => 'kg',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
