<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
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
                'content' => 'This lesson introduces the main concepts covered in ' . strtolower($topic->title) . '.',
                'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'order' => 1,
            ]);

            Lesson::create([
                'topic_id' => $topic->id,
                'title' => 'Lesson 2: Deep Dive into ' . $topic->title,
                'content' => 'This lesson explores deeper aspects of ' . strtolower($topic->title) . ' with examples and best practices.',
                'video_url' => null,
                'order' => 2,
            ]);
        }
    }
}

