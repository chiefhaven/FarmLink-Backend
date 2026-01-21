<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ProducePrice;
use App\Http\Requests\StoreProducePriceRequest;
use App\Http\Requests\UpdateProducePriceRequest;
use App\Models\Produce;
use Illuminate\Http\Request;

class ProducePriceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
        return ProducePrice::with('distributor')->get();
    }

    public function indexJson()
    {
        $produce = Produce::with('Prices')->get();

        // If the request expects JSON (API)
        return response()->json($produce, 200);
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
    public function store(StoreProducePriceRequest $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(ProducePrice $producePrice)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(ProducePrice $producePrice)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateProducePriceRequest $request, ProducePrice $producePrice)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(ProducePrice $producePrice){


        if($producePrice->delete()){
            $producePrices=ProducePrice::all();
            return redirect()->route('market-prices',[
                "prices"=>$producePrices,
            ]);
        }else{
            return redirect()->route('market-prices');
        }
    }

    //for ENUM values of the Available Markets in the db
    public function getMarkets(){
        return ProducePrice::select('market')->distinct()->get();
    }
}
