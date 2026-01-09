<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Produce;
use App\Models\Category;
use App\Http\Requests\StoreProduceRequest;
use App\Http\Requests\UpdateProduceRequest;
use Inertia\Inertia;
use App\Http\Resources\ProduceResource;

class ProduceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        // Get all produce with all their price entries, consider plucking the name and id only:: curently used as a dropdown when creting a new topic
        // $allProduce = Produce::pluck('id','name');
        $allProduce = Produce::pluck('id','name')->map(function($key,$item){
            return ['id'=>$key,'name'=>$item];
        })->values();

        return response()->json(
            $allProduce
        );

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
    public function store(StoreProduceRequest $request)
    {
        //
        $produce=Produce::create($request->validated());
        return new ProduceResource($produce);
    }

    /**
     * Display the specified resource.
     */
    public function show(Produce $produce)
    {
        //return a specified resource
        return new ProduceResource($produce);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Produce $produce)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateProduceRequest $request, Produce $produce)
    {
        //
        $produce->update($request->validated());
        return new ProduceResource($produce);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Produce $produce)
    {
        //
        $produce->delete();
        return response()->noContent();
    }

    //WEBS
    public function produceDash(){
        $crops=Produce::with(['prices'=>function($query){
            $query->with('distributor');
        },'categories'])->get();
        $categories=Category::all();
        return Inertia::render('crops/Crops',[
            "crops"=>$crops,
            'categories'=>$categories,
        ]);
    }
}
