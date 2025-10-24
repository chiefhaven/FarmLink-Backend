<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Topic;

class TopicsTableSeeder extends Seeder
{
    public function run(): void
    {
        Topic::create([
            'title' => 'Introduction to Maize Farming',
            'body' => 'Maize is one of the most important staple crops in Malawi and many parts of Africa. This topic introduces the basics of maize production and its importance in food security.',
        ]);

        Topic::create([
            'title' => 'Soil Preparation for Maize Cultivation',
            'body' => 'Proper soil management and preparation are essential for achieving high maize yields. Learn about ploughing, harrowing, and maintaining soil fertility for maize.',
        ]);

        Topic::create([
            'title' => 'Irrigation and Water Management in Maize Farming',
            'body' => 'Discover efficient irrigation techniques for maize production, including rain-fed and supplemental irrigation strategies for sustainable yields.',
        ]);

        Topic::create([
            'title' => 'Pest and Disease Control in Maize',
            'body' => 'Learn about common maize pests such as the fall armyworm and effective methods to control diseases that affect maize crops.',
        ]);

        Topic::create([
            'title' => 'Post-Harvest Handling and Storage of Maize',
            'body' => 'Understand best practices for maize harvesting, drying, and storage to reduce post-harvest losses and maintain grain quality.',
        ]);
    }
}
