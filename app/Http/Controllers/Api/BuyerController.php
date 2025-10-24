<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Buyer;
use App\Http\Requests\StoreBuyerRequest;
use App\Http\Requests\UpdateBuyerRequest;
use Grimzy\LaravelMysqlSpatial\Types\Point;
use Illuminate\Http\Request;

class BuyerController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // Get parameters from request or default values
        $lat = $request->input('lat', -13.9500); // example default
        $lng = $request->input('lng', 33.8000);  // example default
        $radiusKm = $request->input('radius', 15); // default radius
        $crop = $request->input('crop', null); // optional crop filter

        // Base query using Haversine formula
        $query = Buyer::nearest($lat, $lng, $radiusKm);

        // Filter by preferred crops if provided
        if ($crop) {
            $query->where('preferred_crops', 'like', "%$crop%");
        }

        // Get results
        $buyers = $query->get();

        return response()->json([
            'count' => $buyers->count(),
            'buyers' => $buyers,
        ]);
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
    public function store(StoreBuyerRequest $request)
    {
        $buyer = new Buyer();
        $buyer->location = new Point(-13.9626, 33.7741); // latitude, longitude
        $buyer->save();
    }

    /**
     * Display the specified resource.
     */
    public function show(Buyer $buyer)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Buyer $buyer)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateBuyerRequest $request, Buyer $buyer)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Buyer $buyer)
    {
        //
    }
}
