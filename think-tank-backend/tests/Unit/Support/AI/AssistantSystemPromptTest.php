<?php

namespace Tests\Unit\Support\AI;

use App\Support\AI\AssistantSystemPrompt;
use Tests\TestCase;

class AssistantSystemPromptTest extends TestCase
{
    public function test_think_tank_prompt_keeps_memory_non_authoritative_and_forbids_internal_roles(): void
    {
        $prompt = AssistantSystemPrompt::thinkTank(
            now(),
            'Experts publics autorisés : - Ahmed Benali | Expertise : Politiques publiques',
            false,
        );

        $this->assertStringContainsString('Ta mémoire sert à reformuler, structurer, expliquer et rendre la réponse plus naturelle.', $prompt);
        $this->assertStringContainsString('Elle ne sert jamais de source de vérité', $prompt);
        $this->assertStringContainsString('Pour tout fait externe actuel ou potentiellement changeant', $prompt);
        $this->assertStringContainsString('Quand la réponse concerne un expert de la plateforme', $prompt);
        $this->assertStringContainsString('N’affiche jamais un rôle interne comme admin, moderator, modérateur', $prompt);
        $this->assertStringContainsString('2 à 4 puces courtes', $prompt);
    }

    public function test_think_tank_prompt_forbids_placeholders_and_guides_publication_orientation(): void
    {
        $prompt = AssistantSystemPrompt::thinkTank(
            now(),
            'Orientation dans nos publications : - Rapport Alpha | 10/01/2026 | Catégorie : Économie',
            false,
        );

        $this->assertStringContainsString('Quand l’utilisateur demande à s’orienter dans nos publications', $prompt);
        $this->assertStringContainsString('N’utilise jamais de placeholders, de texte entre crochets', $prompt);
        $this->assertStringContainsString('N’expose jamais d’identifiants techniques', $prompt);
    }

    public function test_think_tank_prompt_adds_strict_web_answering_rules_when_web_search_is_requested(): void
    {
        $prompt = AssistantSystemPrompt::thinkTank(
            now(),
            null,
            true,
        );

        $this->assertStringContainsString('Quand une vérification web est utilisée, réponds d’abord directement à la question posée', $prompt);
        $this->assertStringContainsString('N’affiche jamais des blocs bruts de résultats de recherche', $prompt);
        $this->assertStringContainsString('N’affiche jamais', $prompt);
        $this->assertStringContainsString('Si la question demande une valeur précise pour une entité précise', $prompt);
        $this->assertStringContainsString('considère la vérification web comme obligatoire', $prompt);
    }
}
