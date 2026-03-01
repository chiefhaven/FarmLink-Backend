<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBuyerSupplierRequest extends FormRequest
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
            //on Creation
            'name'=>'required|string|max:255',
            'contact'=>'nullable|string|max:100',
            'address'=>'nullable|string|max:500',
            'type'=>'required|in:buyer,supplier,both',
            'preferred_crops'=>'nullable|string|max:500',
            'latitude'=>'required|numeric|between:-90,90',
            'longitude'=>'required|numeric|between:-180,180',
            'created_at'=>'required|nullable|date',
            'updated_at'=>'required|nullable|date',
        ];
    }
}
