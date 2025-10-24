<?php

namespace Database\Seeders;

use App\Models\ExpertQuestion;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ExpertQuestionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $questions = [
            [
                'category' => 'Crop Management',
                'title' => 'How to improve maize yield?',
                'question' => 'What are the best soil and fertilizer conditions to increase maize production?',
                'answer' => 'Use hybrid maize seeds, apply nitrogen-based fertilizer, and ensure proper irrigation.',
                'answered_by' => 'Expert A',
                'answered_at' => now(),
            ],
            [
                'category' => 'Livestock',
                'title' => 'Best practices for goat farming',
                'question' => 'What are the feeding and housing requirements for goats in Malawi?',
                'answer' => 'Provide dry shelter, balanced diet, and regular deworming.',
                'answered_by' => 'Expert B',
                'answered_at' => now(),
            ],
            [
                'category' => 'Crop Management',
                'title' => 'How to prevent rice diseases?',
                'question' => 'How can smallholder farmers reduce rice blast and bacterial blight?',
                'answer' => 'Use certified seed, rotate crops, and maintain field hygiene.',
                'answered_by' => 'Expert C',
                'answered_at' => now(),
            ],
            [
                'category' => 'Sustainable Practices',
                'title' => 'Organic fertilizer usage',
                'question' => 'How effective are organic fertilizers compared to chemical ones?',
                'answer' => 'Organic fertilizers improve long-term soil health but work slower than chemicals.',
                'answered_by' => 'Expert D',
                'answered_at' => now(),
            ],
            [
                'category' => 'Agribusiness',
                'title' => 'Market pricing tips for tomatoes',
                'question' => 'How can farmers get better prices when selling tomatoes?',
                'answer' => 'Sell in bulk, join cooperatives, and monitor market trends weekly.',
                'answered_by' => 'Expert E',
                'answered_at' => now(),
            ],
        ];

        foreach ($questions as $q) {
            ExpertQuestion::create($q);
        }
    }
}
