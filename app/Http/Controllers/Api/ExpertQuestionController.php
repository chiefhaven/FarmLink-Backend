<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ExpertQuestion;
use App\Http\Requests\StoreExpertQuestionRequest;
use App\Http\Requests\UpdateExpertQuestionRequest;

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
    public function store(StoreExpertQuestionRequest $request)
    {
        //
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
