<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

use App\Models\Topic;

class TopicsTableSeeder extends Seeder
{
    public function run(): void
    {
        Topic::create([
            'title' => 'Introduction to Sustainable Farming',
            'body' => 'Sustainable farming involves managing natural resources efficiently to maintain productivity and reduce environmental impact.',
        ]);

        Topic::create([
            'title' => 'Soil Management Basics',
            'body' => 'Healthy soil is essential for successful crop production. Learn how to test and improve soil fertility.',
        ]);

        Topic::create([
            'title' => 'Modern Irrigation Techniques',
            'body' => 'Explore various irrigation systems such as drip, sprinkler, and pivot systems for efficient water use.',
        ]);
    }
}
