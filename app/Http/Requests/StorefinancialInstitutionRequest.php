<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorefinancialInstitutionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        if($this->user()){//For now test if the user is authenticated::consider user roles and permissions later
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
            'name'=>'required|string|max:255',
            'address'=>'nullable|string|max:255',
            'description'=>'nullable|string',
            'logo_image'=>'required|image|mimes:jpeg,png,jpg,webp,gif|max:2048',
            'contact'=>'nullable|string|max:13',
            'email'=>'nullable|email|max:255',
            'website'=>'nullable|url|max:255',
        ];
    }
}
