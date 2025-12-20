<?php

namespace App\Http\Controllers;

use App\Models\financialInstitution;
use App\Http\Requests\StorefinancialInstitutionRequest;
use App\Http\Requests\UpdatefinancialInstitutionRequest;

class FinancialInstitutionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        // Fetch all institutions, latest first
        $financialInstitutions = FinancialInstitution::latest()->get();

        // Map each institution to include full public logo URL
        $financialInstitutions = $financialInstitutions->map(function ($fi) {
            return [
                'id' => $fi->id,
                'name' => $fi->name,
                'address' => $fi->address,
                'contact' => $fi->contact,
                'logo_image' => $fi->logo_image,
                'logo_url' => $fi->logo_image
                    ? asset('storage/' . $fi->logo_image) // full public URL
                    : asset('images/default-bank.png'),   // default image
                'created_at' => $fi->created_at,
                'updated_at' => $fi->updated_at,
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Financial institutions retrieved successfully',
            'data' => $financialInstitutions,
        ], 200);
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
    public function store(StorefinancialInstitutionRequest $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $institution = FinancialInstitution::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Created successfully',
            'data' => $institution
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(financialInstitution $financialInstitution)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(financialInstitution $financialInstitution)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdatefinancialInstitutionRequest $request, financialInstitution $financialInstitution)
    {
        $institution = FinancialInstitution::find($id);

        if (!$institution) {
            return response()->json([
                'success' => false,
                'message' => 'Financial institution not found'
            ], 404);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $institution->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Updated successfully',
            'data' => $institution
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(financialInstitution $financialInstitution)
    {
        $institution = $financialInstitution;

        if (!$institution) {
            return response()->json([
                'success' => false,
                'message' => 'Financial institution not found'
            ], 404);
        }

        $institution->delete();

        return response()->json([
            'success' => true,
            'message' => 'Deleted successfully'
        ]);
    }
}
