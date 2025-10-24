<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FarmingActivity;
use App\Http\Requests\StoreFarmingActivityRequest;
use App\Http\Requests\UpdateFarmingActivityRequest;

class FarmingActivityController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $activities = FarmingActivity::with('produce')
            ->orderBy('activity_date', 'asc')
            ->get()
            ->groupBy(function ($item) {
                return $item->activity_date;
            });

        return response()->json($activities);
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
    public function store(StoreFarmingActivityRequest $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(FarmingActivity $farmingActivity)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(FarmingActivity $farmingActivity)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateFarmingActivityRequest $request, FarmingActivity $farmingActivity)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(FarmingActivity $farmingActivity)
    {
        //
    }
}
