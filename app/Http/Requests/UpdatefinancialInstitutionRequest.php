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
            //
             'name'=>'sometimes|required|string|max:255',
            'address'=>'sometimes|nullable|string|max:255',
            'description'=>'sometimes|nullable|string',
            'logo_image'=>'sometimes|required|string|max:255',
            'contact'=>'sometimes|nullable|string|max:13',//assuming +265999888999
            'email'=>'sometimes|nullable|string',
            'website'=>'sometimes|nullable|string',
            'updated_at'=>'required|string',
        ];
    }
}
