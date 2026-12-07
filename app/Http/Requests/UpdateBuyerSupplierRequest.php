<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBuyerSupplierRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        //Consider to Authorise the user according to roles permissions
        if($this->user()){
            return true;//auth authorisation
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
            //Validation rules for updating a resource
            'name'=>'sometimes|required|string|max:191',
            'description'=>'sometimes|nullable|string|max:65535',
            'contact'=>'sometimes|nullable|string|max:191',
            'email'=>'sometimes|nullable|email|max:191',
            'address'=>'sometimes|nullable|string|max:191',
            'type'=>'sometimes|required|in:buyer,supplier,both',
            'is_active'=>'sometimes|boolean',
            'preferred_crops'=>'sometimes|nullable|string|max:191',
            'latitude'=>'sometimes|required|numeric|between:-90,90',
            'longitude'=>'sometimes|required|numeric|between:-180,180',
        ];
    }
}
