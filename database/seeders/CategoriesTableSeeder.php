<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CategoriesTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
        DB::table('categories')->insert([
            [
                'name' => 'Grains',
                'description' => 'Nutritious grains and cereals.',
            ],
            [
                'name' => 'Fruits',
                'description' => 'Fresh and delicious fruits.',
            ],
            [
                'name' => 'Vegetables',
                'description' => 'Healthy and organic vegetables.',
            ],
        ]);
    }
}
