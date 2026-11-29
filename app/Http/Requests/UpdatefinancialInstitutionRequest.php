<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatefinancialInstitutionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        if($this->user()){//consider implementation based on access permissions and roles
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
            'name'=>'sometimes|required|string|max:255',
            'address'=>'sometimes|nullable|string|max:255',
            'description'=>'sometimes|nullable|string',
            'logo_image'=>'sometimes|nullable|image|mimes:jpeg,png,jpg,webp,gif|max:2048',
            'contact'=>'sometimes|nullable|string|max:13',
            'email'=>'sometimes|nullable|email|max:255',
            'website'=>'sometimes|nullable|url|max:255',
        ];
    }
}
