<?php

namespace App\Filament\Resources\AIConversations\Pages;

use App\Filament\Resources\AIConversations\AIConversationResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewAIConversation extends ViewRecord
{
    protected static string $resource = AIConversationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
