<?php

namespace App\Http\Controllers\API;

use App\Contracts\AI\RealtimeVoiceSessionServiceContract;
use App\Contracts\AI\VoiceAssistantServiceContract;
use App\Http\Controllers\Controller;
use App\Http\Requests\AI\VoiceSynthesizeRequest;
use App\Http\Requests\AI\VoiceTranscribeRequest;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use RuntimeException;

class AssistantVoiceController extends Controller
{
    public function capabilities(
        VoiceAssistantServiceContract $voice,
        RealtimeVoiceSessionServiceContract $realtime,
    ): JsonResponse
    {
        return response()->json([
            ...$voice->capabilities(),
            'realtime' => $realtime->capabilities(),
        ]);
    }

    public function transcribe(VoiceTranscribeRequest $request, VoiceAssistantServiceContract $voice): JsonResponse
    {
        try {
            return response()->json([
                'message' => 'Transcription prête',
                ...$voice->transcribe(
                    $request->file('audio'),
                    [
                        'language' => $request->input('language'),
                    ],
                ),
            ]);
        } catch (RuntimeException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 503);
        }
    }

    public function synthesize(VoiceSynthesizeRequest $request, VoiceAssistantServiceContract $voice): JsonResponse
    {
        try {
            return response()->json([
                'message' => 'Synthèse prête',
                ...$voice->synthesize(
                    (string) $request->string('text'),
                    [
                        'voice' => $request->input('voice'),
                    ],
                ),
            ]);
        } catch (RuntimeException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 503);
        }
    }

    public function createRealtimeSession(
        Request $request,
        RealtimeVoiceSessionServiceContract $realtime,
    ): JsonResponse {
        try {
            return response()->json([
                'message' => 'Session temps réel prête',
                ...$realtime->createSession([
                    'assistant_context' => $request->input('assistant_context'),
                    'seed_message' => $request->input('seed_message'),
                    'search_web' => $request->boolean('search_web'),
                    'search_max_results' => $request->integer('search_max_results'),
                ]),
            ]);
        } catch (RuntimeException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 503);
        }
    }
}
