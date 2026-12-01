<?php

namespace App\Services\AI;

use App\Contracts\AI\AssistantKnowledgeServiceContract;
use App\Support\AI\AssistantSystemPrompt;

class AssistantRequestPlanner
{
    public function __construct(
        private readonly AssistantKnowledgeServiceContract $knowledge,
    ) {
    }

    public function plan(
        string $message,
        array $history = [],
        array $assistantContext = [],
        bool $webRequested = false,
    ): array {
        $strictExternalVerification = $this->requiresStrictExternalVerification(
            $message,
            $assistantContext,
        );

        $internalContext = $this->knowledge->buildContext(
            $message,
            $history,
            $assistantContext,
        );

        $webEnabled = $strictExternalVerification || $this->knowledge->shouldUseWebSearch(
            $message,
            $history,
            $assistantContext,
            $webRequested,
        );

        $directReply = $this->knowledge->buildDirectReply(
            $message,
            $history,
            $assistantContext,
        );

        return [
            'direct_reply' => $directReply,
            'internal_context' => $internalContext,
            'strict_external_verification' => $strictExternalVerification,
            'system_prompt' => AssistantSystemPrompt::thinkTank(
                now(),
                $internalContext,
                $webEnabled,
            ),
            'web_enabled' => $webEnabled,
        ];
    }

    private function requiresStrictExternalVerification(
        string $message,
        array $assistantContext,
    ): bool {
        $kind = is_string($assistantContext['kind'] ?? null)
            ? trim($assistantContext['kind'])
            : '';

        if (in_array($kind, ['publication', 'publications', 'event', 'events', 'expert', 'experts'], true)) {
            return false;
        }

        $query = mb_strtolower(trim($message));
        if ($query === '') {
            return false;
        }

        $asksExactHolder = $this->containsAny($query, [
            'président',
            'president',
            'premier ministre',
            'prime minister',
            'roi',
            'king',
            'reine',
            'queen',
            'chef d\'état',
            'chef d\'etat',
            'head of state',
            'ceo',
            'pdg',
            'directeur général',
            'directeur general',
            'ministre',
            'gouverneur',
            'governor',
            'maire',
            'mayor',
            'capitale',
            'capital',
        ]);

        $hasTemporalMarker = $this->containsAny($query, [
            'aujourd\'hui',
            'aujourdhui',
            'en ce moment',
            'maintenant',
            'today',
            'current',
            'latest',
            'most recent',
            'récent',
            'récente',
            'recent',
            'dernier',
            'dernière',
            'derniere',
            'nouveau',
            'nouvelle',
            'en 2025',
            'en 2026',
        ]);

        return $asksExactHolder || $hasTemporalMarker;
    }

    private function containsAny(string $haystack, array $needles): bool
    {
        foreach ($needles as $needle) {
            if (str_contains($haystack, $needle)) {
                return true;
            }
        }

        return false;
    }
}
