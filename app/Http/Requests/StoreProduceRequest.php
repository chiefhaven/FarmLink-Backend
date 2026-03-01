<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Facades\Auth;

class StoreProduceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        if( $this->user() !==null){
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
            'category_id'=>'required|string|max:255',
            'name'=>'required|string|max:255',
            'unit'=>'required|string|max:255',
            'created_at'=>'required|string',
            'updated_at'=>'required|string',
        ];
    }
}
