<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ExpertQuestion;
use App\Http\Requests\StoreExpertQuestionRequest;
use App\Http\Requests\UpdateExpertQuestionRequest;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Http\Resources\Api\ExpertQuestionResource;

class ExpertQuestionController extends Controller
{
    // render the initial page
    public function render(Request $request){
        return Inertia::render('expert-questions/ExpertQuestions');
    }
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $questions = ExpertQuestion::where('user_id', $user->id)
        ->orWhere('public', true)
        ->latest()
        ->get();

        return response()->json( $questions, 200);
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
    public function store(StoreExpertQuestionRequest $request)
    {

        // Authenticated user (Sanctum)
        $user = $request->user();

        // Create expert question
        $question = ExpertQuestion::create([
            'user_id'  => $user->id,
            'title'    => $request->title,
            'question' => $request->question,
            'category' => $request->category,
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Your question has been submitted successfully!',
            'data'    => $question,
        ], 201);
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
        $expertQuestion->update($request->validated());
        return new ExpertQuestionResource($expertQuestion);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(ExpertQuestion $expertQuestion)
    {
        //
    }

    //WEBS
    public function forWebAdmin(Request $request){
        return ExpertQuestion::all();
    }
}
