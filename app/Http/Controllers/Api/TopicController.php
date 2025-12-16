<?php

namespace App\Http\Controllers\Api;

use App\Models\Topic;
use App\Http\Requests\StoreTopicRequest;
use App\Http\Requests\UpdateTopicRequest;
use App\Http\Controllers\Controller;
use App\Http\Resources\TopicResource;
use Inertia\Inertia;


class TopicController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        // Fetch all topics with their lessons
        $topics = Topic::with('subtopics')->get();

        // Map topics to include full image URL
        $topics = $topics->map(function ($topic) {
            return [
                'id' => $topic->id,
                'title' => $topic->title,
                'body' => $topic->body,
                'image_url' => $topic->image_url
                    ? asset('storage/images/' . $topic->image_url)
                    : asset('storage/images/maize.jpg'), // default image if null
                'subtopics' => $topic->subtopics,
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Topics retrieved successfully',
            'data' => $topics
        ], 200);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
        $new_topic= new Topic();
        $new_topic->title = '';
        $new_topic->body = '';
        $new_topic->image_url = '';
        $new_topic->sub_titles=[];
        return response()->json([
            'success' => true,
            'message' => 'Topic creation form data',
            'data' => $new_topic
        ], 200);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreTopicRequest $request)
    {
        //
        $topic= Topic::create($request->validated());
        return new TopicResource($topic);
    }

    /**
     * Display the specified resource.
     */
    public function show(Topic $topic)
    {
        //
        // $topic= Topic::with('produce')->get();
        return new TopicResource($topic);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Topic $topic)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateTopicRequest $request, Topic $topic)
    {
        //
        $topic->update($request->validated());
        return new TopicResource($topic);
        
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Topic $topic)
    {
        //
        $topic->delete();
        return response()->noContent();
    }

    //web based access
    public function topicDetails(){
        //
            $topics=Topic::with('subtopics')->get();
        return Inertia::render('topics/ViewTopic',[
            'topics'=>$topics,
        ]);
    }
}
