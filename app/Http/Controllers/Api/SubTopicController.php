<?php

namespace App\Http\Controllers\Api;
use Inertia\Inertia;

use App\Models\SubTopic;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Resources\SubTopicResource;
use App\Http\Requests\UpdateSubTopicRequest;
use App\Http\Requests\StoreSubTopicRequest;

class SubTopicController extends Controller
{
    //list all instances/rows of the subtopic tanle
    public function index(){
        return SubTopic::with('topics')->get();
    }

    //get info of a specified subtopic resource/row
    public function show(SubTopic $subTopic){
        return new SubTopicResource($subTopic);
    }

    //store new resource in mem
    public function store(StoreSubTopicRequest $request){
        //now
        $subTopic=SubTopic::create($request->validated());
        return new SubTopicResource($subTopic);
    }

    //update a resource
    public function update(UpdateSubTopicRequest $request,SubTopic $subTopic){
        $subTopic->update($request->validated());
        return new SubTopicResource($subTopic);
    }

    //delete a resource
    public function destroy(SubTopic $subTopic){
        $subTopic->delete();
        return response()->noContent();
    }

    //for WEBS
    public function create(){
        //render forms via inertia
    }

    public function edit(){
        // render form via inertia
    }

    public function manage(){
        $subtopics=Subtopic::With('topics')->get();
        //render management for subtopics
        return Inertia::render('subtopics/Subtopics',[
            
                'data'=>$subtopics,
            
        ]);
    }
}
