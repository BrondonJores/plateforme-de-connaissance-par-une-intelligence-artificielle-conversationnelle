<?php

namespace App\Jobs;

use App\Contracts\AI\ContentAssistantServiceContract;
use App\Models\AIAnalysis;
use App\Models\Publication;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ImproveTextJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 300;

    public function __construct(
        public Publication $publication,
        public string $textToImprove,
    ) {
    }

    public function handle(ContentAssistantServiceContract $assistant): void
    {
        if (! $assistant->isEnabled()) {
            Log::info('ImproveTextJob skipped because the AI service is disabled', [
                'publication_id' => $this->publication->id,
            ]);

            return;
        }

        try {
            $improvedText = $assistant->improveText($this->textToImprove);

            if ($improvedText === null) {
                return;
            }

            AIAnalysis::create([
                'publication_id' => $this->publication->id,
                'user_id' => $this->publication->author_id,
                'analysis_type' => 'text_improvement',
                'input_data' => [
                    'original_text' => $this->textToImprove,
                ],
                'ai_response' => [
                    'improved_text' => $improvedText,
                ],
                'summary' => Str::limit($improvedText, 180),
                'confidence_score' => 80.0,
            ]);
        } catch (\Throwable $exception) {
            Log::error('ImproveTextJob failed', [
                'publication_id' => $this->publication->id,
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
