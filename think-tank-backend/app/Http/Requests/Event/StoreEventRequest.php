<?php

namespace App\Http\Requests\Event;

use Illuminate\Foundation\Http\FormRequest;

class StoreEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create events');
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'event_type' => 'required|in:conference,workshop,debate,webinar',
            'location' => 'nullable|string|max:255',
            'meeting_link' => 'nullable|url',
            'start_datetime' => 'required|date|after:now',
            'end_datetime' => 'required|date|after:start_datetime',
            'max_participants' => 'nullable|integer|min:1',
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Le titre est requis',
            'event_type.required' => 'Le type d\'événement est requis',
            'start_datetime.required' => 'La date de début est requise',
            'start_datetime.after' => 'L\'événement doit être dans le futur',
            'end_datetime.after' => 'La date de fin doit être après la date de début',
        ];
    }
}
