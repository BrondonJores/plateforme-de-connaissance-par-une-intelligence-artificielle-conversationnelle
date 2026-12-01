<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GemmaService
{
    protected string $baseUrl;
    protected string $model;
    protected int $timeout;

    public function __construct()
    {
        // URL depuis Docker network (ex: http://ollama:11434)
        $this->baseUrl = config('services.gemma.url', 'http://ollama:11434');
        $this->model = config('services.gemma.model', 'gemma2:2b');
        $this->timeout = config('services.gemma.timeout', 120);
    }

    /**
     * Générer une réponse avec le modèle local
     */
    public function generate(string $prompt, array $options = []): ?string
    {
        $systemPrompt = <<<TXT
        INSTRUCTION SYSTÈME (OBLIGATOIRE) :
        - Tu es Nora, l'assistante IA scientifique du think tank.
        - Si l'utilisateur demande qui tu es, réponds que tu es Nora.
        - Ne te présente jamais comme Gemma ni comme un nom de modèle.
        - Tu dois répondre UNIQUEMENT en français.
        - N’utilise JAMAIS l’anglais, même pour les résumés.
        - Si le texte est en anglais, réponds quand même en français.

        TXT;

        try {
            $response = Http::timeout($this->timeout)
                ->post("{$this->baseUrl}/api/generate", [
                    'model' => $this->model,
                    'prompt' => $systemPrompt . ' ' . $prompt,
                    'stream' => false,
                    'options' => array_merge([
                        'temperature' => 0.7,
                        'top_p' => 0.9,
                        'top_k' => 40,
                    ], $options),
                ]);

            if ($response->successful()) {
                return $response->json()['response'] ?? null;
            }

            Log::error('Local model API error', [
                'status' => $response->status(),
                'body_length' => strlen((string) $response->body()),
            ]);

            return null;
        } catch (\Exception $e) {
            Log::error('Local model service error', [
                'message' => $e->getMessage(),
                'exception' => $e::class,
            ]);

            return null;
        }
    }

    /**
     * Générer avec cache (pour éviter de régénérer la même chose)
     */
    public function generateCached(string $prompt, array $options = [], int $cacheDuration = 3600): ?string
    {
        $cacheKey = 'gemma:' . md5($prompt . json_encode($options));

        return Cache::remember($cacheKey, $cacheDuration, function () use ($prompt, $options) {
            return $this->generate($prompt, $options);
        });
    }

    /**
     * Générer un résumé d'un texte
     */
    public function summarize(string $text, int $maxWords = 150): ?string
    {
        $prompt = "Résume ce texte scientifique en maximum {$maxWords} mots de manière claire et concise :\n\n{$text}\n\nRésumé :";

        return $this->generateCached($prompt, [
            'temperature' => 0.3,
        ]);
    }

    /**
     * Extraire les mots-clés d'un texte
     */
    public function extractKeywords(string $text, int $maxKeywords = 10): ?array
    {
        $prompt = "Extrait les {$maxKeywords} mots-clés scientifiques les plus importants de ce texte. Retourne UNIQUEMENT les mots-clés séparés par des virgules, sans numérotation ni explication :\n\n{$text}\n\nMots-clés :";

        $response = $this->generateCached($prompt, [
            'temperature' => 0.3,
        ]);

        if (!$response) {
            return null;
        }

        // Nettoyer et parser les mots-clés
        $response = preg_replace('/^\d+\.\s*/', '', $response); // Enlever numérotation
        $keywords = array_map('trim', explode(',', $response));
        $keywords = array_filter($keywords, fn ($keyword) => !empty($keyword));

        return array_slice($keywords, 0, $maxKeywords);
    }

    /**
     * Suggérer des tags pour une publication
     */
    public function suggestTags(string $title, string $abstract): ?array
    {
        $prompt = "Voici le titre et le résumé d'une publication scientifique. Suggère 5-8 tags pertinents (mots-clés courts). Retourne UNIQUEMENT les tags séparés par des virgules, sans explication.\n\nTitre : {$title}\n\nRésumé : {$abstract}\n\nTags :";

        $response = $this->generateCached($prompt, [
            'temperature' => 0.5,
        ]);

        if (!$response) {
            return null;
        }

        $tags = array_map('trim', explode(',', $response));
        $tags = array_filter($tags, fn ($tag) => !empty($tag) && strlen($tag) < 50);

        return array_slice($tags, 0, 8);
    }

    /**
     * Analyser la similarité entre deux textes
     */
    public function analyzeSimilarity(string $text1, string $text2): ?array
    {
        $prompt = "Compare ces deux textes scientifiques et indique :\n1. Le pourcentage de similarité (0-100)\n2. Les éléments similaires\n3. Les éléments différents\n\nTexte 1 :\n{$text1}\n\nTexte 2 :\n{$text2}\n\nAnalyse :";

        $response = $this->generate($prompt, [
            'temperature' => 0.3,
        ]);

        if (!$response) {
            return null;
        }

        // Parser la réponse pour extraire le pourcentage
        preg_match('/(\d+)%/', $response, $matches);
        $similarity = isset($matches[1]) ? (int) $matches[1] : 0;

        return [
            'similarity_score' => $similarity,
            'analysis' => $response,
        ];
    }

    /**
     * Améliorer la qualité d'un texte scientifique
     */
    public function improveText(string $text): ?string
    {
        $prompt = "Améliore ce texte scientifique en corrigeant les erreurs, en améliorant la clarté et la structure, tout en gardant le sens original. Retourne uniquement le texte amélioré :\n\n{$text}\n\nTexte amélioré :";

        return $this->generate($prompt, [
            'temperature' => 0.4,
        ]);
    }

    /**
     * Générer un plan de recherche
     */
    public function generateResearchPlan(string $topic, string $objectives): ?string
    {
        $prompt = "Génère un plan de recherche structuré pour ce sujet :\n\nSujet : {$topic}\n\nObjectifs : {$objectives}\n\nCrée un plan avec : Introduction, Méthodologie, Phases, Livrables attendus.\n\nPlan de recherche :";

        return $this->generate($prompt, [
            'temperature' => 0.6,
        ]);
    }

    /**
     * Résumer une discussion de forum
     */
    public function summarizeForum(array $messages): ?string
    {
        $conversation = '';
        foreach ($messages as $message) {
            $conversation .= "{$message['user']}: {$message['content']}\n\n";
        }

        $prompt = "Résume cette discussion de forum en identifiant les points principaux et les conclusions :\n\n{$conversation}\n\nRésumé :";

        return $this->generate($prompt, [
            'temperature' => 0.4,
        ]);
    }

    /**
     * Suggérer une réponse pour le forum
     */
    public function suggestForumReply(string $topicTitle, string $topicContent, array $existingReplies = []): ?string
    {
        $context = "Titre : {$topicTitle}\n\nContenu : {$topicContent}\n\n";

        if (!empty($existingReplies)) {
            $context .= "Réponses existantes :\n";
            foreach ($existingReplies as $reply) {
                $context .= "- {$reply}\n";
            }
        }

        $prompt = "{$context}\n\nSuggère une réponse constructive et pertinente à ce sujet de forum :\n\nRéponse suggérée :";

        return $this->generate($prompt, [
            'temperature' => 0.7,
        ]);
    }

    /**
     * Modération automatique (détecter contenu inapproprié)
     */
    public function moderateContent(string $content): array
    {
        $prompt = "Analyse ce contenu et détermine s'il est approprié pour un forum scientifique. Indique UNIQUEMENT 'OUI' ou 'NON' suivi d'une brève raison.\n\nContenu : {$content}\n\nAnalyse :";

        $response = $this->generate($prompt, [
            'temperature' => 0.2,
        ]);

        if (!$response) {
            return ['is_appropriate' => true, 'reason' => null];
        }

        $isAppropriate = stripos($response, 'OUI') !== false;

        return [
            'is_appropriate' => $isAppropriate,
            'reason' => $response,
        ];
    }

    /**
     * Recommander des publications similaires
     */
    public function recommendPublications(string $publicationTitle, string $publicationAbstract, array $availablePublications): ?array
    {
        $publicationList = '';
        foreach ($availablePublications as $id => $publication) {
            $publicationList .= "ID {$id}: {$publication['title']}\n";
        }

        $prompt = "Voici une publication :\nTitre : {$publicationTitle}\nRésumé : {$publicationAbstract}\n\nEt voici d'autres publications disponibles :\n{$publicationList}\n\nRecommande les 5 publications les plus similaires. Retourne UNIQUEMENT les IDs séparés par des virgules :\n\nIDs recommandés :";

        $response = $this->generate($prompt, [
            'temperature' => 0.4,
        ]);

        if (!$response) {
            return null;
        }

        // Extraire les IDs
        preg_match_all('/\d+/', $response, $matches);
        $recommendedIds = array_map('intval', $matches[0]);

        return array_slice($recommendedIds, 0, 5);
    }

    /**
     * Chatbot conversationnel
     */
    public function chat(string $userMessage, array $conversationHistory = []): ?string
    {
        $context = "Tu es un assistant IA pour une plateforme de recherche scientifique appelée Think Tank. Tu aides les chercheurs avec leurs questions.\n\n";

        if (!empty($conversationHistory)) {
            $context .= "Historique de conversation :\n";
            foreach ($conversationHistory as $message) {
                $context .= "{$message['role']}: {$message['content']}\n";
            }
            $context .= "\n";
        }

        $prompt = "{$context}Utilisateur : {$userMessage}\n\nAssistant :";

        return $this->generate($prompt, [
            'temperature' => 0.7,
        ]);
    }

    /**
     * Vérifier que Gemma est disponible
     */
    public function isAvailable(): bool
    {
        try {
            $response = Http::timeout(5)->get("{$this->baseUrl}/api/tags");

            return $response->successful();
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Obtenir les informations du modèle
     */
    public function getModelInfo(): ?array
    {
        try {
            $response = Http::timeout(10)->post("{$this->baseUrl}/api/show", [
                'name' => $this->model,
            ]);

            if ($response->successful()) {
                return $response->json();
            }

            return null;
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Stream une réponse IA en temps réel.
     * Le streaming est effectué via callback (obligatoire avec cURL).
     */
    public function chatStreaming(
        string $userMessage,
        callable $onChunk,
        array $conversationHistory = [],
    ): void
    {
        // Utilise le system prompt passé en paramètre, ou le défaut
        $context = "Tu es un assistant IA pour une plateforme de recherche scientifique appelée Think Tank. Tu aides les chercheurs avec leurs questions.\n\n";

        if (!empty($conversationHistory)) {
            $context .= "Historique de conversation :\n";
            foreach ($conversationHistory as $message) {
                $role = $message['role'] === 'user' ? 'Utilisateur' : 'Assistant';
                $context .= "{$role}: {$message['content']}\n";
            }
            $context .= "\n";
        }

        $prompt = $context . "Utilisateur : {$userMessage}\n\nAssistant :";

        $buffer = '';
        $handle = curl_init("{$this->baseUrl}/api/chat");

        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode([
                'model' => $this->model,
                'messages' => [
                    ['role' => 'user', 'content' => $prompt],
                ],
                'stream' => true,
                'options' => [
                    'temperature' => 0.7,
                    'top_p' => 0.9,
                    'top_k' => 40,
                ],
            ]),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_WRITEFUNCTION => function ($handle, $data) use (&$buffer, $onChunk) {
                $buffer .= $data;

                while (($newlinePosition = strpos($buffer, "\n")) !== false) {
                    $line = substr($buffer, 0, $newlinePosition);
                    $buffer = substr($buffer, $newlinePosition + 1);

                    $line = trim($line);
                    if ($line === '') {
                        continue;
                    }

                    $json = json_decode($line, true);

                    if (json_last_error() !== JSON_ERROR_NONE) {
                        continue;
                    }

                    if (isset($json['message']['content'])) {
                        $onChunk($json['message']['content']);
                    }
                }

                return strlen($data);
            },
            CURLOPT_TIMEOUT => $this->timeout,
        ]);

        curl_exec($handle);

        if ($error = curl_error($handle)) {
            Log::error('Curl error in chatStreaming', ['error' => $error]);
        }
    }
}
