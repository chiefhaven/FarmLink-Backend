<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ExpertQuestion;
use App\Http\Requests\StoreExpertQuestionRequest;
use App\Http\Requests\UpdateExpertQuestionRequest;
use Auth;
use GuzzleHttp\Psr7\Request;

class ExpertQuestionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return response()->json(ExpertQuestion::latest()->get());
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreExpertQuestionRequest $request, Request $httpRequest)
    {
        // Determine the user: guard for API or default web guard
        $user = Auth::guard('api')->check()
            ? Auth::guard('api')->user()
            : Auth::user();

        if (!$user) {
            if ($httpRequest->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Unauthorized.'
                ], 401);
            }
            return redirect()->back()->with('error', 'You must be logged in to submit a question.');
        }

        // Create the expert question
        $question = ExpertQuestion::create([
            'user_id' => $user->id,
            'title' => $request->title,
            'question' => $request->question,
            'category' => $request->category,
        ]);

        // Return JSON for API requests
        if ($httpRequest->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Your question has been submitted successfully!',
                'data' => $question
            ], 201);
        }

        // Redirect back for web requests
        return redirect()->back()->with('success', 'Your question has been submitted successfully!');
    }

    /**
     * Display the specified resource.
     */
    public function show(ExpertQuestion $expertQuestion)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(ExpertQuestion $expertQuestion)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateExpertQuestionRequest $request, ExpertQuestion $expertQuestion)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(ExpertQuestion $expertQuestion)
    {
        //
    }
}
