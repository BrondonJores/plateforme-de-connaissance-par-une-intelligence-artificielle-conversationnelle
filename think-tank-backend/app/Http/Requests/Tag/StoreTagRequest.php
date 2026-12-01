<?php

namespace App\Http\Requests\Tag;

use Illuminate\Foundation\Http\FormRequest;

class StoreTagRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage tags');
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:100|unique:tags',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Le nom du tag est requis',
            'name.unique' => 'Ce tag existe déjà',
        ];
    }
}
