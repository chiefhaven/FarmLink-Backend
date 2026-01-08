<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCategoryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        if($this->user()){
            return true;
        }
        return false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            //
            'name'=>'required|string|max:255|unique:categories,name',//make sure a category name doesn't repeat
            'description'=>'sometimes|required|string',
            'created_at'=>'required|string',
            'updated_at'=>'required|string',
        ];
    }

    public function messages(){
        return[
            'name.unique'=>'Category with this name already exists',
        ];
    }
}
