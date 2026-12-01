<?php

namespace App\Filament\Resources\AIConversations\Pages;

use App\Filament\Resources\AIConversations\AIConversationResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditAIConversation extends EditRecord
{
    protected static string $resource = AIConversationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
