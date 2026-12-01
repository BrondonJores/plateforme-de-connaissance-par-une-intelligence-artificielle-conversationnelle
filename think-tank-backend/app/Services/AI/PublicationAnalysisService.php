<?php

namespace App\Services\AI;

use App\Contracts\AI\PublicationAnalysisServiceContract;
use App\Contracts\TextGenerationService;
use App\Models\AIAnalysis;
use App\Models\Publication;
use App\Models\Tag;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class PublicationAnalysisService implements PublicationAnalysisServiceContract
{
    public function __construct(
        private readonly TextGenerationService $generator,
        private readonly AIResponseParser $parser,
    ) {
    }

    public function isEnabled(): bool
    {
        return $this->generator->isEnabled();
    }

    public function analyze(Publication $publication, int $userId): array
    {
        if (! $this->isEnabled()) {
            throw new RuntimeException('Le service d’analyse IA est désactivé.');
        }

        $publication->loadMissing(['tags', 'category']);

        $response = $this->generator->generateText([
            [
                'role' => 'user',
                'content' => $this->buildPrompt($publication),
            ],
        ], 'Tu analyses des publications et tu réponds uniquement avec les éléments demandés.', 1600);

        $analysis = $this->parseAnalysisResponse($response);

        DB::transaction(function () use ($publication, $userId, $analysis): void {
            $publication->update([
                'ai_summary' => $analysis['summary'],
                'ai_keywords' => $analysis['keywords'],
            ]);

            AIAnalysis::create([
                'publication_id' => $publication->id,
                'user_id' => $userId,
                'analysis_type' => 'summarization',
                'input_data' => ['content_length' => strlen(strip_tags((string) $publication->content))],
                'ai_response' => ['summary' => $analysis['summary']],
                'summary' => $analysis['summary'],
                'confidence_score' => 85.0,
            ]);

            AIAnalysis::create([
                'publication_id' => $publication->id,
                'user_id' => $userId,
                'analysis_type' => 'topic_extraction',
                'input_data' => ['content_length' => strlen(strip_tags((string) $publication->content))],
                'ai_response' => [
                    'keywords' => $analysis['keywords'],
                    'suggested_tags' => $analysis['suggested_tags'],
                ],
                'summary' => $analysis['keywords'] !== []
                    ? 'Mots-clés : ' . implode(', ', $analysis['keywords'])
                    : 'Aucun mot-clé exploitable extrait',
                'confidence_score' => 80.0,
            ]);

            AIAnalysis::create([
                'publication_id' => $publication->id,
                'user_id' => $userId,
                'analysis_type' => 'sentiment',
                'input_data' => ['content_length' => strlen(strip_tags((string) $publication->content))],
                'ai_response' => [
                    'sentiment' => $analysis['sentiment'],
                    'confidence' => $analysis['confidence'],
                ],
                'summary' => 'Sentiment détecté : ' . $analysis['sentiment'],
                'confidence_score' => $analysis['confidence'],
            ]);

            if ($publication->tags()->count() === 0 && $analysis['suggested_tags'] !== []) {
                foreach ($analysis['suggested_tags'] as $tagName) {
                    $tag = Tag::query()->firstOrCreate(['name' => $tagName]);
                    $publication->tags()->syncWithoutDetaching($tag->id);
                }
            }
        });

        return $analysis;
    }

    private function buildPrompt(Publication $publication): string
    {
        $content = trim(strip_tags((string) $publication->content));
        $abstract = trim((string) ($publication->abstract ?? ''));

        return implode("
", [
            'Analyse la publication suivante et réponds uniquement avec un objet JSON valide.',
            'Format attendu :',
            '{',
            '  "summary": "Résumé en 3 ou 4 phrases",',
            '  "keywords": ["mot-clé 1", "mot-clé 2", "mot-clé 3"],',
            '  "sentiment": "positif|négatif|neutre",',
            '  "confidence": 0-100,',
            '  "suggested_tags": ["tag 1", "tag 2", "tag 3"]',
            '}',
            '',
            "Titre : {$publication->title}",
            'Résumé : ' . ($abstract !== '' ? $abstract : 'Non renseigné'),
            'Catégorie : ' . ($publication->category?->name ?: 'Non renseignée'),
            'Tags existants : ' . ($publication->tags->pluck('name')->implode(', ') ?: 'Aucun'),
            '',
            'Contenu :',
            $content,
        ]);
    }

    private function parseAnalysisResponse(string $response): array
    {
        $jsonData = $this->extractJsonObject($response);
        [$fallbackSummary, $fallbackKeywords] = $this->parser->extractSummaryAndKeywords($response);

        $summary = trim((string) ($jsonData['summary'] ?? ''));
        if ($summary === '') {
            $summary = trim($fallbackSummary);
        }
        if ($summary === '') {
            $summary = Str::limit(trim($response), 280);
        }

        $keywords = $this->normalizeList($jsonData['keywords'] ?? []);
        if ($keywords === []) {
            $keywords = array_slice($fallbackKeywords, 0, 5);
        }

        $suggestedTags = $this->normalizeList(
            $jsonData['suggested_tags']
                ?? $this->extractLineValue($response, ['Tags suggérés', 'Tags suggeres', 'Tags'])
                ?? []
        );

        $sentiment = $this->normalizeSentiment(
            $jsonData['sentiment']
                ?? $this->extractLineValue($response, ['Sentiment'])
                ?? 'neutre'
        );

        $confidence = $this->normalizeConfidence(
            $jsonData['confidence']
                ?? $this->extractLineValue($response, ['Confiance', 'Confidence'])
                ?? 70
        );

        return [
            'summary' => $summary,
            'keywords' => array_slice($keywords, 0, 5),
            'sentiment' => $sentiment,
            'confidence' => $confidence,
            'suggested_tags' => array_slice($suggestedTags, 0, 5),
        ];
    }

    private function extractJsonObject(string $response): array
    {
        if (preg_match('/\{[\s\S]*\}/u', $response, $matches) !== 1) {
            return [];
        }

        $decoded = json_decode($matches[0], true);

        return is_array($decoded) ? $decoded : [];
    }

    private function normalizeList(mixed $value): array
    {
        if (is_string($value)) {
            $value = preg_split('/[,;
]+/u', $value) ?: [];
        }

        if (! is_array($value)) {
            return [];
        }

        return collect($value)
            ->map(static fn ($item): string => trim((string) $item))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function extractLineValue(string $response, array $labels): ?string
    {
        foreach (preg_split('/
||
/', $response) as $line) {
            foreach ($labels as $label) {
                if (preg_match('/^' . preg_quote($label, '/') . '\s*:\s*(.+)$/iu', trim($line), $matches) === 1) {
                    return trim($matches[1]);
                }
            }
        }

        return null;
    }

    private function normalizeSentiment(mixed $value): string
    {
        $normalized = Str::lower(trim((string) $value));

        return match (true) {
            str_contains($normalized, 'positif'),
            str_contains($normalized, 'positive') => 'positif',
            str_contains($normalized, 'negatif'),
            str_contains($normalized, 'négatif'),
            str_contains($normalized, 'negative') => 'négatif',
            default => 'neutre',
        };
    }

    private function normalizeConfidence(mixed $value): float
    {
        if (is_string($value)) {
            $value = str_replace(',', '.', $value);
            $value = preg_replace('/[^\d.\-]+/', '', $value);
        }

        $confidence = is_numeric($value) ? (float) $value : 70.0;

        return max(0.0, min(100.0, $confidence));
    }
}
