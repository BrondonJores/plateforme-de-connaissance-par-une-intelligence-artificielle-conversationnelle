<?php

namespace App\Http\Requests\Notification;

use Illuminate\Foundation\Http\FormRequest;

class CreateNotificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasRole(['admin', 'moderator']);
    }

    public function rules(): array
    {
        return [
            'user_id' => 'required|exists:users,id',
            'type' => 'required|in:comment,mention,event_reminder,new_publication,project_update',
            'title' => 'required|string|max:255',
            'message' => 'nullable|string|max:1000',
            'related_url' => 'nullable|string|max:255',
        ];
    }
}
