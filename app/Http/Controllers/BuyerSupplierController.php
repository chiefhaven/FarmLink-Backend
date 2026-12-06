<?php

namespace App\Http\Controllers;

use App\Models\BuyerSupplier;
use App\Http\Requests\StoreBuyerSupplierRequest;
use App\Http\Requests\UpdateBuyerSupplierRequest;
use Illuminate\Http\Request;
use Log;
use Inertia\Inertia;
use App\Http\Resources\Api\BuyerSupplierResource;


class BuyerSupplierController extends Controller
{
    // for rendering the page
    public function render(Request $request){
        return Inertia::render('users/buyers/Buyers');
    }
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // Get parameters from request or default values
        $lat = $request->input('lat', -13.9500);
        $lng = $request->input('lng', 33.8000);
        $radiusKm = $request->input('radius', 15);
        $crop = $request->input('crop', null);
        $type = $request->input('type'); // 'buyer' or 'supplier'

        Log::info("Searching for $type within $radiusKm km of ($lat, $lng) with crop filter: " . ($crop ?? 'none'));

        // Base query using Haversine formula
        $query = BuyerSupplier::nearest($lat, $lng, $radiusKm, $type)->with('purchases_supplies');

        // Filter by preferred crops if provided
        if ($crop) {
            $query->where('preferred_crops', 'like', "%$crop%");
        }

        // Get results
        $buyerSupplier = $query->get();


        Log::info($buyerSupplier);


        return response()->json([
            'count' => $buyerSupplier->count(),
            'buyerSupplier' => $buyerSupplier,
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
    public function store(StoreBuyerSupplierRequest $request)
    {
        $buyerSupplier = new BuyerSupplier();
        $buyerSupplier->location = new Point(-13.9626, 33.7741); // latitude, longitude
        $buyerSupplier->save();
    }

    public function storeWeb(StoreBuyerSupplierRequest $request)
    {
        $data = $request->validated();
        $data['latitude'] ??= -13.9626;
        $data['longitude'] ??= 33.7741;

        $buyerSupplier = BuyerSupplier::create($data);

        return response()->json([
            'status' => 'success',
            'message' => 'Buyer/Supplier created successfully.',
            'data' => new BuyerSupplierResource($buyerSupplier),
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(BuyerSupplier $buyerSupplier)
    {
        //
        return response()->json([
            'data' => new BuyerSupplierResource($buyerSupplier),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(BuyerSupplier $buyerSupplier)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateBuyerSupplierRequest $request, BuyerSupplier $buyerSupplier)
    {
        //update an existing resource
        $buyerSupplier->update($request->validated());
        return response()->json([
            'status' => 'success',
            'message' => 'Buyer/Supplier updated successfully.',
            'data' => new BuyerSupplierResource($buyerSupplier),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(BuyerSupplier $buyerSupplier)
    {
        //for deleting a resource
        $data=['status'=>'error', 'message'=>'Failed to delete Buyer/Supplier.'];
        $buyerSupplier->delete();
        if($buyerSupplier){
            $data=['status'=>'success', 'message'=>'Buyer/Supplier deleted successfully.'];
        }
        return response()->json($data);
    }

    //Gather info for dropdowns
    public function getBuyerSuppliersByType($type){
        //Consider adding those whose type are 'both'
        $allSuppliers = BuyerSupplier::where('type',$type)->orWhere('type','both')->pluck('id','name')->map(function($key,$item){
            return ['id'=>$key,'name'=>$item];
        })->values();

        return response()->json(
            $allSuppliers
        );
    }

    //Get all buyerSuppliers for admin dash management
    public function getAllBuyerSuppliers(){
        $allBuyerSuppliers = BuyerSupplier::with('producePrices')->get();  
        return $allBuyerSuppliers;
    }
}
