<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSubTopicRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;//for now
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
            'topic_id'=>'required|numeric|min:1',
            'title'=>'required|string|max:255',
            'video_url'=>'nullable|string|max:255',
            'order'=>'required|numeric|min:1',
            'content'=>'required|string',

        ];
    }
}
