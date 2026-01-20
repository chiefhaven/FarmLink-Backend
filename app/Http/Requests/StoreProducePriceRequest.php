<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreProducePriceRequest extends FormRequest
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
            //rules for creating a new resource
            'produce_id'=>'required|decimal|exists:produces,id',
            'buyers_suppliers_id'=>'required|nullable|decimal',
            'market'=>'required|string|max:255',
            'price'=>'required|decimal',
            'price_date'=>'required|date',
            'created_at'=>'required|nullable|date',
            'updated_at'=>'required|nullable|date',
        ];
    }
}
