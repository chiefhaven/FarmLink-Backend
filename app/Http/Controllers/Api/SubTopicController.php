<?php

namespace App\Http\Controllers;

use App\Models\SubTopic;
use App\Http\Requests\StoreLessonRequest;
use App\Http\Requests\UpdateLessonRequest;

class SubTopicController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
        return SubTopic::all();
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
    public function store(StoreLessonRequest $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(SubTopic $subTopic)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(SubTopic $subTopic)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateLessonRequest $request, SubTopic $subTopic)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(SubTopic $subTopic)
    {
        //
    }
}
