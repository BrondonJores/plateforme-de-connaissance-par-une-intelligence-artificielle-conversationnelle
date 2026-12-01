<?php

namespace App\Jobs;

use App\Contracts\AI\PublicationAnalysisServiceContract;
use App\Models\Publication;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class GenerateAIAnalysis implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 300;

    public function __construct(
        public Publication $publication,
        public ?int $initiatorUserId = null,
    ) {
    }

    public function handle(PublicationAnalysisServiceContract $analysisService): void
    {
        if (! $analysisService->isEnabled()) {
            Log::info('AI analysis skipped because the service is disabled', [
                'publication_id' => $this->publication->id,
            ]);

            return;
        }

        try {
            Log::info('Generating AI analysis for publication', [
                'publication_id' => $this->publication->id,
            ]);

            $result = $analysisService->analyze(
                publication: $this->publication->fresh(['tags', 'category']),
                userId: $this->initiatorUserId ?? (int) $this->publication->author_id,
            );

            Log::info('AI analysis completed for publication', [
                'publication_id' => $this->publication->id,
                'has_summary' => ! empty($result['summary']),
                'keywords_count' => count($result['keywords'] ?? []),
                'sentiment' => $result['sentiment'] ?? null,
            ]);
        } catch (\Throwable $exception) {
            Log::error('AI analysis failed for publication', [
                'publication_id' => $this->publication->id,
                'error' => $exception->getMessage(),
                'trace' => $exception->getTraceAsString(),
            ]);

            $this->fail($exception);
        }
    }
}
