<?php

namespace App\Http\Requests\Publication;

use Illuminate\Foundation\Http\FormRequest;

class StorePublicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create publications');
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'abstract' => 'nullable|string|max:1000',
            'content' => 'required|string',
            'category_id' => 'required|exists:categories,id',
            'status' => 'sometimes|in:draft,under_review,published,archived',
            'cover_image' => 'nullable|image|mimes:jpeg,png,jpg|max:5120',
            'file_attachment' => 'nullable|file|mimes:pdf,doc,docx|max:10240',
            'co_authors' => 'nullable|array',
            'co_authors.*' => 'exists:users,id',
            'tags' => 'nullable|array',
            'tags.*' => 'exists:tags,id',
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Le titre est requis',
            'content.required' => 'Le contenu est requis',
            'category_id.required' => 'La catégorie est requise',
            'category_id.exists' => 'Cette catégorie n\'existe pas',
            'cover_image.image' => 'Le fichier doit être une image',
            'cover_image.max' => 'L\'image ne doit pas dépasser 5 Mo',
            'file_attachment.mimes' => 'Le fichier doit être au format PDF, DOC ou DOCX',
            'file_attachment.max' => 'Le fichier ne doit pas dépasser 10 Mo',
        ];
    }
}
