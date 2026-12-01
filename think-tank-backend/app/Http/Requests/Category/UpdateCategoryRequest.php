<?php

namespace App\Http\Requests\Category;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage categories');
    }

    public function rules(): array
    {
        $categoryId = $this->route('category')->id;

        return [
            'name' => ['sometimes', 'string', 'max:100', Rule::unique('categories')->ignore($categoryId)],
            'description' => 'nullable|string|max:500',
            'parent_id' => [
                'nullable',
                'exists:categories,id',
                function ($attribute, $value, $fail) use ($categoryId) {
                    // Empêcher qu'une catégorie soit son propre parent
                    if ($value == $categoryId) {
                        $fail('Une catégorie ne peut pas être son propre parent');
                    }
                },
            ],
        ];
    }
}
