<?php

namespace App\Http\Requests\Project;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');
        return $this->user()->can('update', $project);
    }

    public function rules(): array
    {
        return [
            'title' => 'sometimes|string|max:255',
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
