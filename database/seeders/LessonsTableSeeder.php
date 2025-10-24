<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Lesson;
use App\Models\Topic;

class LessonsTableSeeder extends Seeder
{
    public function run(): void
    {
        // Get all topics
        $topics = Topic::all();

        foreach ($topics as $topic) {
            Lesson::create([
                'topic_id' => $topic->id,
                'title' => 'Lesson 1: Overview of ' . $topic->title,
                'content' => 'This lesson provides an introduction to ' . strtolower($topic->title) .
                             ', highlighting key concepts, importance, and basic practices for successful maize production.',
                'video_url' => 'https://www.youtube.com/watch?v=8HkDBMbOh5w',
                'order' => 1,
            ]);

            Lesson::create([
                'topic_id' => $topic->id,
                'title' => 'Lesson 2: Best Practices in ' . $topic->title,
                'content' => 'In this lesson, we go deeper into ' . strtolower($topic->title) .
                             ' with field demonstrations, real-world examples, and modern agricultural techniques tailored for maize farmers.',
                'video_url' => null,
                'order' => 2,
            ]);
        }
    }
}
