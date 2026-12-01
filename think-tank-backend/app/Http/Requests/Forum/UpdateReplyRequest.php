<?php

namespace App\Http\Requests\Forum;

use Illuminate\Foundation\Http\FormRequest;

class UpdateReplyRequest extends FormRequest
{
    public function authorize(): bool
    {
        $reply = $this->route('reply');

        return $this->user()->can('update', $reply);
    }

    public function rules(): array
    {
        return [
            'content' => 'required|string|max:5000',
        ];
    }
}