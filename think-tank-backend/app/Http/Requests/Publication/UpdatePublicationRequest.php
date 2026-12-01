<?php

namespace App\Http\Requests\Publication;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePublicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $publication = $this->route('publication');
        return $this->user()->can('update', $publication);
    }

    public function rules(): array
    {
        return [
            'title' => 'sometimes|string|max:255',
            'abstract' => 'nullable|string|max:1000',
            'content' => 'sometimes|string',
            'category_id' => 'sometimes|exists:categories,id',
            'status' => 'sometimes|in:draft,under_review,published,archived',
            'cover_image' => 'nullable|image|mimes:jpeg,png,jpg|max:5120',
            'file_attachment' => 'nullable|file|mimes:pdf,doc,docx|max:10240',
            'co_authors' => 'nullable|array',
            'co_authors.*' => 'exists:users,id',
            'tags' => 'nullable|array',
            'tags.*' => 'exists:tags,id',
        ];
    }
}
