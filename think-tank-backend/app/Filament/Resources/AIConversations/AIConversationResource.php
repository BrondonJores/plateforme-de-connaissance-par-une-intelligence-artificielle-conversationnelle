<?php

namespace App\Filament\Resources\AIConversations;

use App\Filament\Resources\AIConversations\Pages\CreateAIConversation;
use App\Filament\Resources\AIConversations\Pages\EditAIConversation;
use App\Filament\Resources\AIConversations\Pages\ListAIConversations;
use App\Filament\Resources\AIConversations\Pages\ViewAIConversation;
use App\Filament\Resources\AIConversations\Schemas\AIConversationForm;
use App\Filament\Resources\AIConversations\Schemas\AIConversationInfolist;
use App\Filament\Resources\AIConversations\Tables\AIConversationsTable;
use App\Models\AIConversation;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class AIConversationResource extends Resource
{
    protected static ?string $model = AIConversation::class;

    protected static string|null|BackedEnum $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static ?string $navigationLabel = 'Conversations IA';

    protected static string|null|\UnitEnum $navigationGroup = 'Intelligence Artificielle';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return AIConversationForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return AIConversationInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AIConversationsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAIConversations::route('/'),
            'create' => CreateAIConversation::route('/create'),
            'view' => ViewAIConversation::route('/{record}'),
            'edit' => EditAIConversation::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::whereDate('created_at', today())->count();
    }
}
