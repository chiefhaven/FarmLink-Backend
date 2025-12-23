<?php

namespace App\Http\Controllers;
use App\Models\Category;
use App\Http\Resources\CategoryResource;

use Illuminate\Http\Request;


class CategoryController extends Controller
{
    //for showing all resources
    public function index(){
        //
        return Category::all();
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
    public function store(Request $request){
        //
    }

    //for updating a resource
    public function update(Request $request, Category $category){
        //
    }

    //for deleting a resource
    public function destroy(Category $category){
        //
    }

}
