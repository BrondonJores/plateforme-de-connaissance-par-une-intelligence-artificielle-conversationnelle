<?php

namespace App\Http\Requests\AI;

use Illuminate\Foundation\Http\FormRequest;

class GenerateSummaryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('use ai assistant');
    }

    public function rules(): array
    {
        return [
            'publication_id' => 'required|exists:publications,id',
        ];
    }
}
