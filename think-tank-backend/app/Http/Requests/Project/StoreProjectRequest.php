<?php

namespace App\Http\Requests\Project;

use Illuminate\Foundation\Http\FormRequest;

class StoreProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create projects');
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'objectives' => 'nullable|string',
            'status' => 'sometimes|in:planning,active,completed,paused',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after:start_date',
            'members' => 'nullable|array',
            'members.*' => 'exists:users,id',
        ];
    }
}
