<?php

namespace App\Http\Requests\AI;

use Illuminate\Foundation\Http\FormRequest;

class VoiceSynthesizeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $availableVoices = array_values((array) config('services.voice.tts.available_voices', []));

        return [
            'text' => 'required|string|max:5000',
            'voice' => array_filter([
                'nullable',
                'string',
                'max:80',
                $availableVoices !== [] ? 'in:' . implode(',', $availableVoices) : null,
            ]),
        ];
    }
}
