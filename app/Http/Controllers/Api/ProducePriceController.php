<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ProducePrice;
use App\Http\Requests\StoreProducePriceRequest;
use App\Http\Requests\UpdateProducePriceRequest;

class ProducePriceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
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
    public function destroy(ProducePrice $producePrice)
    {
        //
        try {
            //code...
            if($producePrice->delete()){
                return [
                    "message"=>'ku dilita zikutheka ndithu',
                ];
            }else{
                return[
                    "message"=>'zasolobana',
                ];
            }
            
        } catch (\Throwable $th) {
            //throw $th;
            return [
                "message"=>'error deleting the specified resource',
            ];
        }
    }
}
