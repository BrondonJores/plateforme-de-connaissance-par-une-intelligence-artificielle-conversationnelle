<?php

namespace App\Http\Requests\AI;

use Illuminate\Foundation\Http\FormRequest;

class StreamChatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'message' => 'required|string|max:5000',
            'history' => 'nullable|array|max:20',
            'history.*' => 'array',
            'history.*.role' => 'required_with:history.*|string|in:user,assistant',
            'history.*.content' => 'required',
            'request_id' => 'nullable|string|max:100',
            'assistant_context' => 'nullable|array:kind,resourceId,intent',
            'assistant_context.kind' => 'nullable|string|in:publication,publications,expert,experts',
            'assistant_context.resourceId' => 'nullable|integer|min:1',
            'assistant_context.intent' => 'nullable|string|max:50',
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
            'history.array' => 'L’historique doit être fourni sous forme de liste',
            'history.max' => 'L’historique ne peut pas contenir plus de 20 messages',
            'history.*.role.in' => 'Chaque message de l’historique doit avoir un rôle valide',
            'history.*.content.required' => 'Chaque message de l’historique doit contenir un contenu',
            'request_id.max' => 'L’identifiant de requête est trop long',
            'assistant_context.array' => 'Le contexte assistant contient des champs non autorisés',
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
