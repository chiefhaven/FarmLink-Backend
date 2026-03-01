<?php

namespace App\Http\Controllers;
use App\Models\Category;
use App\Http\Resources\CategoryResource;
use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use Inertia\Inertia;

use Illuminate\Http\Request;


class CategoryController extends Controller
{
    //for showing all resources
    public function index(){
        //
        $categories=Category::with('produces')->get();
        return Inertia::render('categories/Categories',[
            "categories"=>$categories,
        ]);
    }
    //for rendering form
    public function create(){}

    // for showung a specific resource
    public function show(Category $category){
        //load with the respective crop/produce
        $category->with('produce');
        return new CategoryResource($category);
    }
    
    //for storing a resource in memory
    public function store(StoreCategoryRequest $request){
        //
        $category=Category::create($request->validated());
        return new CategoryResource($category);
    }

    //for updating a resource
    public function update(UpdateCategoryRequest $request, Category $category){
        //
        $category->update($request->validated());
        return new CategoryResource($category);
    }

    //for deleting a resource
    public function destroy(Category $category){
        //delete a resource
        $category->delete();
        return response()->noContent();
    }

}
