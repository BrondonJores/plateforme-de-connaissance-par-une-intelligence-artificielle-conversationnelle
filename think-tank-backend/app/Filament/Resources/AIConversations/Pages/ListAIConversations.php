<?php

namespace App\Filament\Resources\AIConversations\Pages;

use App\Filament\Resources\AIConversations\AIConversationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAIConversations extends ListRecords
{
    protected static string $resource = AIConversationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
