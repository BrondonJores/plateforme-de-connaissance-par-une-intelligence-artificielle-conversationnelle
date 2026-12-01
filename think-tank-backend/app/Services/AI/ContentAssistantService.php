<?php

namespace App\Services\AI;

use App\Contracts\AI\ContentAssistantServiceContract;
use App\Contracts\TextGenerationService;
use App\Models\ForumTopic;
use App\Models\Publication;
use App\Models\ResearchProject;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ContentAssistantService implements ContentAssistantServiceContract
{
    public function __construct(
        private readonly TextGenerationService $generator,
    ) {
    }

    public function isEnabled(): bool
    {
        return $this->generator->isEnabled();
    }

    public function improveText(string $text): ?string
    {
        $cleanText = trim(strip_tags($text));
        if ($cleanText === '') {
            return null;
        }

        return $this->ask(
            prompt: "Texte d'origine :
{$cleanText}

Réécris ce texte dans un français plus clair, plus fluide et plus professionnel. Conserve toutes les informations importantes, n'invente rien et retourne uniquement la version améliorée.",
            system: "Tu es un assistant éditorial francophone précis et sobre.",
            maxTokens: 1600,
        );
    }

    public function generateResearchPlan(ResearchProject $project): ?string
    {
        $prompt = implode("
", [
            'Prépare un plan de recherche professionnel en français.',
            'Structure attendue :',
            '1. Objectif général',
            '2. Questions de recherche',
            '3. Méthodologie recommandée',
            '4. Livrables',
            '5. Risques et points de vigilance',
            '6. Prochaines étapes sur 30 jours',
            '',
            "Titre : {$project->title}",
            'Description : ' . ($project->description ?: 'Non renseignée'),
            'Objectifs : ' . ($project->objectives ?: 'Non renseignés'),
            'Statut : ' . ($project->status ?: 'Non renseigné'),
            'Date de début : ' . ($project->start_date?->format('d/m/Y') ?: 'Non renseignée'),
            'Date de fin : ' . ($project->end_date?->format('d/m/Y') ?: 'Non renseignée'),
            '',
            'Réponds en Markdown clair et directement exploitable.',
        ]);

        return $this->ask(
            prompt: $prompt,
            system: "Tu es un assistant méthodologique pour projets de recherche.",
            maxTokens: 1800,
        );
    }

    public function summarizeForumTopic(ForumTopic $topic): ?string
    {
        $prompt = implode("
", [
            'Rédige un résumé utile et fidèle de cette discussion de forum.',
            'Structure attendue :',
            '- Résumé',
            '- Points clés',
            '- Questions ouvertes',
            '- Points de consensus ou de désaccord',
            '',
            $this->buildForumContext($topic),
            '',
            'Réponds en Markdown concis.',
        ]);

        return $this->ask(
            prompt: $prompt,
            system: "Tu es un assistant de synthèse francophone pour communautés et forums.",
            maxTokens: 1400,
        );
    }

    public function suggestForumReply(ForumTopic $topic): ?string
    {
        $prompt = implode("
", [
            'Propose une réponse prête à être publiée dans ce topic.',
            'Contraintes :',
            '- français naturel et professionnel',
            '- ton utile, respectueux et concret',
            '- pas de promesse non vérifiable',
            '- base-toi uniquement sur le contexte fourni',
            '',
            $this->buildForumContext($topic),
            '',
            'Retourne uniquement la réponse proposée, en Markdown simple si utile.',
        ]);

        return $this->ask(
            prompt: $prompt,
            system: "Tu es un assistant de rédaction pour réponses de forum.",
            maxTokens: 1200,
        );
    }

    public function recommendPublicationIds(Publication $publication, array $candidates, int $limit = 5): array
    {
        if (! $this->isEnabled() || $candidates === []) {
            return [];
        }

        $limit = max(1, min(10, $limit));
        $publication->loadMissing(['category', 'tags']);

        $candidateMap = collect($candidates)
            ->map(function (array $candidate): array {
                $candidate['id'] = (int) ($candidate['id'] ?? 0);
                $candidate['title'] = trim((string) ($candidate['title'] ?? ''));
                $candidate['abstract'] = trim((string) ($candidate['abstract'] ?? ''));
                $candidate['category'] = trim((string) ($candidate['category'] ?? ''));
                $candidate['tags'] = array_values(array_filter(array_map(
                    static fn ($tag): string => trim((string) $tag),
                    (array) ($candidate['tags'] ?? []),
                )));

                return $candidate;
            })
            ->filter(fn (array $candidate): bool => $candidate['id'] > 0 && $candidate['title'] !== '')
            ->keyBy('id');

        if ($candidateMap->isEmpty()) {
            return [];
        }

        $prompt = implode("
", [
            'Sélectionne les publications les plus similaires à la publication source.',
            "Retourne uniquement un JSON valide sous forme de tableau d'identifiants, par exemple [12, 4, 9].",
            "Maximum {$limit} identifiants.",
            '',
            'Publication source :',
            json_encode($this->serializePublication($publication), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            '',
            'Candidats :',
            json_encode($candidateMap->values()->all(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);

        $response = $this->ask(
            prompt: $prompt,
            system: "Tu recommandes des publications similaires et tu réponds uniquement avec un tableau JSON d'identifiants.",
            maxTokens: 700,
        );

        $recommendedIds = $this->parseRecommendedIds(
            response: $response,
            validIds: $candidateMap->keys()->all(),
            excludedId: (int) $publication->id,
            limit: $limit,
        );

        if ($recommendedIds !== []) {
            return $recommendedIds;
        }

        return $this->fallbackRecommendationIds($publication, $candidateMap->values()->all(), $limit);
    }

    private function ask(string $prompt, ?string $system = null, int $maxTokens = 1024): ?string
    {
        if (! $this->isEnabled()) {
            return null;
        }

        try {
            $response = $this->generator->generateText([
                ['role' => 'user', 'content' => $prompt],
            ], $system, $maxTokens);

            return $this->normalizeTextResponse($response);
        } catch (\Throwable $exception) {
            Log::warning('Content assistant request failed', [
                'message' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    private function normalizeTextResponse(string $response): ?string
    {
        $normalized = trim($response);
        $normalized = (string) preg_replace('/\A```(?:markdown|md|text|json)?\s*/iu', '', $normalized);
        $normalized = (string) preg_replace('/\s*```\z/u', '', $normalized);
        $normalized = trim($normalized);

        return $normalized !== '' ? $normalized : null;
    }

    private function buildForumContext(ForumTopic $topic): string
    {
        $topic->loadMissing(['creator', 'replies.user']);

        $messages = $topic->replies
            ->take(20)
            ->map(function ($reply, int $index): string {
                $author = $reply->user?->full_name ?: $reply->user?->username ?: 'Utilisateur';

                return ($index + 1) . ". {$author} : {$reply->content}";
            })
            ->implode("
");

        return implode("
", [
            "Titre du topic : {$topic->title}",
            'Description : ' . ($topic->description ?: 'Aucune description.'),
            'Créé par : ' . ($topic->creator?->full_name ?: $topic->creator?->username ?: 'Auteur inconnu'),
            '',
            'Messages :',
            $messages !== '' ? $messages : 'Aucune réponse pour le moment.',
        ]);
    }

    private function serializePublication(Publication $publication): array
    {
        return [
            'id' => (int) $publication->id,
            'title' => $publication->title,
            'abstract' => trim((string) ($publication->abstract ?? '')),
            'category' => $publication->category?->name,
            'tags' => $publication->tags->pluck('name')->values()->all(),
        ];
    }

    private function parseRecommendedIds(?string $response, array $validIds, int $excludedId, int $limit): array
    {
        if ($response === null) {
            return [];
        }

        $decoded = null;

        if (preg_match('/\[[\s\S]*\]/u', $response, $matches) === 1) {
            $decoded = json_decode($matches[0], true);
        }

        if (! is_array($decoded)) {
            preg_match_all('/\d+/u', $response, $matches);
            $decoded = $matches[0] ?? [];
        }

        return collect($decoded)
            ->map(static fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id !== $excludedId && in_array($id, $validIds, true))
            ->unique()
            ->take($limit)
            ->values()
            ->all();
    }

    private function fallbackRecommendationIds(Publication $publication, array $candidates, int $limit): array
    {
        $sourceText = implode(' ', array_filter([
            $publication->title,
            $publication->abstract,
            $publication->category?->name,
            implode(' ', $publication->tags->pluck('name')->all()),
        ]));
        $sourceTerms = $this->extractTerms($sourceText);

        return collect($candidates)
            ->map(function (array $candidate) use ($sourceTerms): array {
                $candidateText = implode(' ', array_filter([
                    $candidate['title'] ?? '',
                    $candidate['abstract'] ?? '',
                    $candidate['category'] ?? '',
                    implode(' ', $candidate['tags'] ?? []),
                ]));

                return [
                    'id' => (int) ($candidate['id'] ?? 0),
                    'score' => $this->scoreTerms($sourceTerms, $this->extractTerms($candidateText)),
                ];
            })
            ->filter(fn (array $candidate): bool => $candidate['id'] > 0 && $candidate['score'] > 0)
            ->sortByDesc('score')
            ->take($limit)
            ->pluck('id')
            ->values()
            ->all();
    }

    private function extractTerms(string $text): array
    {
        $terms = preg_split('/[^\pL\pN]+/u', Str::lower(Str::ascii($text))) ?: [];
        $stopWords = [
            'avec', 'dans', 'pour', 'sans', 'plus', 'moins', 'tres', 'trop', 'chez', 'cette', 'cet',
            'sur', 'sous', 'entre', 'vers', 'depuis', 'apres', 'avant', 'publication', 'publications',
            'article', 'articles', 'projet', 'projets', 'forum', 'discussion', 'analyse', 'resume',
            'titre', 'abstract', 'the', 'and', 'for', 'with', 'that', 'this', 'from', 'into', 'about',
            'your', 'vous', 'nous', 'des', 'les', 'une', 'par', 'est', 'sont', 'que', 'qui', 'aux', 'ses',
        ];

        return collect($terms)
            ->map(static fn (string $term): string => trim($term))
            ->filter(fn (string $term): bool => mb_strlen($term) >= 4 && ! in_array($term, $stopWords, true))
            ->unique()
            ->values()
            ->all();
    }

    private function scoreTerms(array $sourceTerms, array $candidateTerms): int
    {
        if ($sourceTerms === [] || $candidateTerms === []) {
            return 0;
        }

        return count(array_intersect($sourceTerms, $candidateTerms));
    }
}
