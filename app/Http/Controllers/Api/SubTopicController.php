<?php

namespace App\Http\Controllers\Api;

use App\Models\SubTopic;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Resources\SubTopicResource;

class SubTopicController extends Controller
{
    //list all instances/rows of the subtopic tanle
    public function index(){
        return SubTopic::all();
    }

    //get info of a specified subtopic resource/row
    public function show(SubTopic $subTopic){
        return new SubTopicResource($subTopic);
    }

    //store new resource in mem
    public function store(){}

    //update a resource
    public function update(){}

    //delete a resource
    public function destroy(SubTopic $subTopic){
        $subTopic->delete();
        return response()->noContent();
    }
}
