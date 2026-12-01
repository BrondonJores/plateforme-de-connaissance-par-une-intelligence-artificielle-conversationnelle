<?php

namespace App\Http\Requests\Poll;

use Illuminate\Foundation\Http\FormRequest;

class StorePollRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create polls');
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'end_date' => 'nullable|date|after:now',
            'options' => 'required|array|min:2',
            'options.*' => 'required|string|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'options.required' => 'Veuillez ajouter au moins 2 options',
            'options.min' => 'Un sondage doit avoir au moins 2 options',
        ];
    }
}
