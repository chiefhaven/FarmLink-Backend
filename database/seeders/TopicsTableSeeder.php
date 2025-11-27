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
            'body' => 'Maize is the most widely grown cereal crop in Malawi and a key contributor to food security and household income. This introduction covers the economic importance and role of maize in rural livelihoods.',
        ]);

        Topic::create([
            'title' => 'Agricultural Context and Seasonal Calendar',
            'body' => 'Malawi’s agricultural calendar is driven by rainfall patterns, with major activities including land preparation, planting, weeding, fertilizer application, harvesting, and storage.',
        ]);

        Topic::create([
            'title' => 'Land Preparation',
            'body' => 'Proper land preparation improves soil aeration, moisture retention, weed suppression, and foundation for healthy maize growth.',
        ]);

        Topic::create([
            'title' => 'Soil Fertility and Manure Application',
            'body' => 'Soil fertility management ensures adequate nutrient supply using manure, crop rotation, conservation farming, and balanced fertilizer application.',
        ]);

        Topic::create([
            'title' => 'Seed Selection and Varieties',
            'body' => 'Farmers should select maize seed varieties based on rainfall zones, maturity duration, disease resistance, yield potential, and market demand.',
        ]);

        Topic::create([
            'title' => 'Planting and Germination',
            'body' => 'Correct planting depth, spacing, ridge preparation, and seed handling increase germination rates and plant vigor.',
        ]);

        Topic::create([
            'title' => 'Irrigation and Water Management',
            'body' => 'Includes rain-fed maize production, conservation moisture practices, and supplemental irrigation strategies to reduce drought stress.',
        ]);

        Topic::create([
            'title' => 'Weed and Nutrient Management',
            'body' => 'Appropriate weeding practices control competition and ensure nutrients are utilized efficiently during the crop’s critical growth stages.',
        ]);

        Topic::create([
            'title' => 'Pest and Disease Control',
            'body' => 'Identifies threats such as Fall Armyworm, Maize Streak Virus, and stem borers, alongside integrated pest management approaches.',
        ]);

        Topic::create([
            'title' => 'Harvesting and Post-Harvest Handling',
            'body' => 'Proper harvesting, drying, shelling, and storage practices minimize losses and preserve grain quality for food or sale.',
        ]);
    }
}
