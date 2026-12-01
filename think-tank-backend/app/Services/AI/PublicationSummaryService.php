<?php

namespace App\Services\AI;

use App\Contracts\AI\PublicationSummaryServiceContract;
use App\Contracts\TextGenerationService;
use App\Models\AIAnalysis;
use App\Models\Publication;

class PublicationSummaryService implements PublicationSummaryServiceContract
{
    public function __construct(
        private readonly TextGenerationService $generator,
        private readonly AIResponseParser $parser,
    ) {
    }

    public function generateFor(Publication $publication, int $userId): array
    {
        if ($publication->ai_summary) {
            return [
                'message' => 'Résumé existant',
                'summary' => $publication->ai_summary,
                'keywords' => $publication->ai_keywords ?? [],
            ];
        }

        $aiText = $this->generator->generateText([
            [
                'role' => 'user',
                'content' => $this->buildPrompt($publication),
            ],
        ]);

        [$summary, $keywords] = $this->parser->extractSummaryAndKeywords($aiText);

        $publication->update([
            'ai_summary' => $summary,
            'ai_keywords' => $keywords,
        ]);

        AIAnalysis::create([
            'publication_id' => $publication->id,
            'user_id' => $userId,
            'analysis_type' => 'summarization',
            'input_data' => ['content_length' => strlen($publication->content)],
            'ai_response' => ['summary' => $summary, 'keywords' => $keywords],
            'summary' => $summary,
            'confidence_score' => 0.85,
        ]);

        return [
            'message' => 'Résumé généré',
            'summary' => $summary,
            'keywords' => $keywords,
        ];
    }

    private function buildPrompt(Publication $publication): string
    {
        return "Génère un résumé concis (3-4 phrases) et extrais 5 mots-clés de ce texte:\n\nTitre : {$publication->title}\n\nContenu : {$publication->content}";
    }
}