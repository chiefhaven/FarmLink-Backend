<?php

namespace Database\Seeders;

use App\Models\FarmingActivity;
use App\Models\Produce;
use Carbon\Carbon;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class FarmingActivitySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $maize = Produce::where('name', 'Maize')->first();

        if ($maize) {
            $activities = [
                ['Land preparation', 'Prepare the land for planting maize.'],
                ['Plant maize', 'Sow maize seeds in well-prepared soil.'],
                ['Weeding', 'Remove weeds around maize plants to prevent competition.'],
                ['Apply fertilizer', 'Use Urea or NPK fertilizer after 3 weeks of planting.'],
                ['Harvest maize', 'Harvest mature maize cobs after drying.'],
            ];

            foreach ($activities as $index => $activity) {
                FarmingActivity::create([
                    'produce_id' => $maize->id,
                    'activity_date' => Carbon::now()->addDays($index * 7),
                    'title' => $activity[0],
                    'description' => $activity[1],
                ]);
            }
        }

    }
}
