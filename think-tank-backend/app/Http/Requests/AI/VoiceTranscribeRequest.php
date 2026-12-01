<?php

namespace App\Http\Requests\AI;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

class VoiceTranscribeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $maxKilobytes = max(1024, ((int) config('services.voice.stt.max_upload_mb', 10)) * 1024);
        $allowedExtensions = ['webm', 'wav', 'mp3', 'mp4', 'm4a', 'ogg', 'oga', 'opus'];
        $allowedMimeTypes = [
            'audio/webm',
            'video/webm',
            'audio/wav',
            'audio/x-wav',
            'audio/mpeg',
            'audio/mp3',
            'audio/mp4',
            'audio/x-m4a',
            'audio/aac',
            'audio/ogg',
            'audio/oga',
            'audio/opus',
            'application/ogg',
            'application/octet-stream',
        ];

        return [
            'audio' => [
                'required',
                'file',
                'max:' . $maxKilobytes,
                function (string $attribute, mixed $value, Closure $fail) use ($allowedExtensions, $allowedMimeTypes): void {
                    if (!$value instanceof UploadedFile) {
                        $fail('Le fichier audio est invalide.');

                        return;
                    }

                    $extensions = array_filter([
                        strtolower((string) $value->extension()),
                        strtolower((string) $value->clientExtension()),
                    ]);

                    $mimeTypes = array_filter([
                        strtolower((string) $value->getMimeType()),
                        strtolower((string) $value->getClientMimeType()),
                    ]);

                    $hasAllowedExtension = count(array_intersect($extensions, $allowedExtensions)) > 0;
                    $hasAllowedMimeType = count(array_intersect($mimeTypes, $allowedMimeTypes)) > 0;

                    if (!$hasAllowedExtension && !$hasAllowedMimeType) {
                        $fail('Le type du fichier audio n’est pas pris en charge.');
                    }
                },
            ],
            'language' => 'nullable|string|max:12',
        ];
    }

    public function messages(): array
    {
        return [
            'audio.max' => 'Le fichier audio dépasse la taille maximale autorisée.',
        ];
    }
}
