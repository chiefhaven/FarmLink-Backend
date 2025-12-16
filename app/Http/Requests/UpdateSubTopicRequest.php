<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSubTopicRequest extends FormRequest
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
            'topic_id'=>'sometimes|required|numeric|min:1',
            'title'=>'sometimes|required|string|max:255',
            'content'=>'sometimes|required|string',
            'video_url'=>'sometimes|string|nullable|max:255',
            'order'=>'sometimes|required|numeric|min:1',
        ];
    }
}
