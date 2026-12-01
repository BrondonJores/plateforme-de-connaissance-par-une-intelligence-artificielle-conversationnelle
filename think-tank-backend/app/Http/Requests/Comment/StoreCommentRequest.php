<?php

namespace App\Http\Requests\Comment;

use Illuminate\Foundation\Http\FormRequest;

class StoreCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create comments');
    }

    public function rules(): array
    {
        return [
            'publication_id' => 'required|exists:publications,id',
            'contenu' => 'required|string|max:2000',
            'parent_id' => 'nullable|exists:comments,id',
        ];
    }

    public function messages(): array
    {
        return [
            'contenu.required' => 'Le commentaire ne peut pas être vide',
            'contenu.max' => 'Le commentaire ne doit pas dépasser 2000 caractères',
        ];
    }
}
