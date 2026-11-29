<?php

namespace App\Http\Controllers;

use App\Models\financialInstitution;
use App\Http\Requests\StorefinancialInstitutionRequest;
use App\Http\Requests\UpdatefinancialInstitutionRequest;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\JsonResponse;
use App\Http\Resources\FinancialInstitutionResource;
use Illuminate\Support\Facades\Storage;

class FinancialInstitutionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function render(){
        return Inertia::render('financial-institutions/FinancialInstitutions');
    }
    public function index()
    {
        $financialInstitutions = FinancialInstitution::latest()->get();

        // Map institutions to include full logo URL
        $financialInstitutions = $financialInstitutions->map(function ($fi) {
            return [
                'id' => $fi->id,
                'name' => $fi->name,
                'address' => $fi->address,//for web
                'email' => $fi->email,//for web
                'website' => $fi->website,//for web
                'contact' => $fi->contact,
                'description' => $fi->description,//for web
                'logo_image' => $this->logoUrl($fi->logo_image),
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
        $data = $request->validated();
        $data['logo_image'] = $request->file('logo_image')
            ->store('financialinstitutions', 'institution_logos');

        $institution = FinancialInstitution::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Created successfully',
            'data' => $institution
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id): JsonResponse
    {
        $financialInstitution = FinancialInstitution::findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $financialInstitution->id,
                'name' => $financialInstitution->name,
                'logo_image' => $this->logoUrl($financialInstitution->logo_image),
                'contact' => $financialInstitution->contact,
                'email' => $financialInstitution->email,
                'website' => $financialInstitution->website,
                'address' => $financialInstitution->address,
                'description' => $financialInstitution->description,
                'created_at' => $financialInstitution->created_at,
                'updated_at' => $financialInstitution->updated_at,
            ],
        ], 200);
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
    public function update(UpdatefinancialInstitutionRequest $request, FinancialInstitution $id)
    {
        $data = $request->validated();

        if ($request->hasFile('logo_image')) {
            $oldLogo = $id->logo_image;
            $data['logo_image'] = $request->file('logo_image')
                ->store('financialinstitutions', 'institution_logos');

            $this->deleteStoredLogo($oldLogo);
        }

        $id->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Updated successfully',
            'data' => new FinancialInstitutionResource($id)
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(financialInstitution $financialInstitution)
    {
        $this->deleteStoredLogo($financialInstitution->logo_image);
        $financialInstitution->delete();

        return response()->json([
            'success' => true,
            'message' => 'Deleted successfully'
        ]);
    }

    private function logoUrl(?string $logo): string
    {
        if (!$logo) {
            return asset('images/default-bank.png');
        }

        $path = str_contains($logo, '/') ? $logo : 'financialinstitutions/' . $logo;
        return asset('storage/' . $path);
    }

    private function deleteStoredLogo(?string $logo): void
    {
        if (!$logo || str_starts_with($logo, 'http://') || str_starts_with($logo, 'https://')) {
            return;
        }

        Storage::disk('institution_logos')->delete($logo);
        Storage::disk('public')->delete($logo);
    }
}
