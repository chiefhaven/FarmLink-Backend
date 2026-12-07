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
            'name'=>'required|string|max:191',
            'description'=>'nullable|string|max:65535',
            'contact'=>'nullable|string|max:191',
            'email'=>'nullable|email|max:191',
            'address'=>'nullable|string|max:191',
            'type'=>'required|in:buyer,supplier,both',
            'is_active'=>'boolean',
            'preferred_crops'=>'nullable|string|max:191',
            'latitude'=>'nullable|numeric|between:-90,90',
            'longitude'=>'nullable|numeric|between:-180,180',
            'created_at'=>'required|nullable|date',
            'updated_at'=>'required|nullable|date',
        ];
    }
}
