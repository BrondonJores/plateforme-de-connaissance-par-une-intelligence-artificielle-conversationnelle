<?php

namespace App\Http\Requests\Forum;

use Illuminate\Foundation\Http\FormRequest;

class StoreReplyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('reply topics');
    }

    public function rules(): array
    {
        return [
            'topic_id' => 'required|exists:forum_topics,id',
            'content' => 'required|string|max:5000',
        ];
    }
}
