<?php

namespace App\Http\Requests\Poll;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VotePollRequest extends FormRequest
{
    public function authorize(): bool
    {
        $poll = $this->route('poll');

        return $this->user()->can('vote', $poll);
    }

    public function rules(): array
    {
        $pollId = $this->route('poll')->id;

        return [
            'option_id' => [
                'required',
                Rule::exists('poll_options', 'id')->where(fn ($query) => $query->where('poll_id', $pollId)),
            ],
        ];
    }
}