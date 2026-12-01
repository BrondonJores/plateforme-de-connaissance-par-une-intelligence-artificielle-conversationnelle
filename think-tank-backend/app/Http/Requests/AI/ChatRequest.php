<?php

namespace App\Http\Requests\AI;

use Illuminate\Foundation\Http\FormRequest;

class ChatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('use ai assistant');
    }

    public function rules(): array
    {
        return [
            'message' => 'required|string|max:5000',
            'session_id' => 'nullable|string|max:100',
            'context' => 'nullable|array:assistant_context',
            'context.assistant_context' => 'nullable|array:kind,resourceId,intent',
            'context.assistant_context.kind' => 'nullable|string|in:publication,publications,expert,experts',
            'context.assistant_context.resourceId' => 'nullable|integer|min:1',
            'context.assistant_context.intent' => 'nullable|string|max:50',
            'search_web' => 'nullable|boolean',
            'search_domains' => 'nullable|array|max:10',
            'search_domains.*' => 'string|max:255',
            'search_max_results' => 'nullable|integer|min:1|max:10',
            'search_max_uses' => 'nullable|integer|min:1|max:10',
        ];
    }

    public function messages(): array
    {
        return [
            'message.required' => 'Le message ne peut pas être vide',
            'message.max' => 'Le message est trop long (maximum 5000 caractères)',
            'context.array' => 'Le contexte du chat contient des champs non autorisés',
            'context.assistant_context.array' => 'Le contexte assistant contient des champs non autorisés',
            'search_domains.array' => 'Les domaines de recherche doivent être fournis sous forme de liste',
            'search_domains.max' => 'Vous ne pouvez pas restreindre la recherche à plus de 10 domaines',
            'search_max_results.integer' => 'Le nombre maximal de résultats doit être un entier',
            'search_max_results.min' => 'Le nombre maximal de résultats doit être supérieur ou égal à 1',
            'search_max_results.max' => 'Le nombre maximal de résultats ne peut pas dépasser 10',
            'search_max_uses.integer' => 'Le nombre maximal de résultats doit être un entier',
            'search_max_uses.min' => 'Le nombre maximal de résultats doit être supérieur ou égal à 1',
            'search_max_uses.max' => 'Le nombre maximal de résultats ne peut pas dépasser 10',
        ];
    }
}
