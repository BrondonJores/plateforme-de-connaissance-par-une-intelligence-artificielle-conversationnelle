<?php

namespace App\Filament\Pages;

use App\Contracts\AI\ChatGenerationServiceContract;
use App\Contracts\AI\WebSearchServiceContract;
use Filament\Pages\Page;

class AiChat extends Page
{
    protected static string|null|\BackedEnum $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static ?string $navigationLabel = 'Nora';

    protected static string|null|\UnitEnum $navigationGroup = 'Intelligence Artificielle';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.ai-chat';

    public static function canAccess(): bool
    {
        return config('services.haystack.enabled', false);
    }

    public function getTitle(): string
    {
        return 'Nora';
    }

    public function getHeading(): string
    {
        return 'Nora · Think Tank';
    }

    public function getSubheading(): ?string
    {
        $model = (string) config('services.gemma.model', 'gemma2:2b');
        /** @var WebSearchServiceContract $webSearch */
        $webSearch = app(WebSearchServiceContract::class);
        /** @var ChatGenerationServiceContract $chat */
        $chat = app(ChatGenerationServiceContract::class);

        if ($chat->supportsWebSearch()) {
            return "Cockpit conversationnel local propulsé par {$model}, avec pipeline Haystack + SearXNG opérationnel.";
        }

        if ($chat->isEnabled() && $webSearch->isEnabled()) {
            return "Cockpit conversationnel local propulsé par {$model}. Haystack ou SearXNG est configuré mais n’est pas encore joignable.";
        }

        return "Cockpit conversationnel local propulsé par {$model}. Recherche web non configurée.";
    }
}
