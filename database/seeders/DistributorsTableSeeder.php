<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DistributorsTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
        DB::table('distributors')->insert([
            [
                'name' => 'Fresh Farms Distributors',
                'phone' => '123-456-7890',
                'email' => 'freshfarms@farmlink.com',
                'notes' => 'Reliable distributor specializing in organic produce.',
                'selling_as' => 'Fresh Farms Co.',
                'longitude' => -122.4194,
                'latitude' => 37.7749,
            ],
            [
                'name' => 'Green Valley Suppliers',
                'phone' => '987-654-3210',
                'email' => 'greenvalley@farmlink.com',
                'notes' => 'Known for fresh vegetables and fruits.',
                'selling_as'=>'Green Valley Co.',
               'longitude' => -120.4194,
                'latitude' => 40.7749,

            ],
            ]);
    }
}
