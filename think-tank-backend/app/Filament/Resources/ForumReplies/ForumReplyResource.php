<?php

namespace App\Filament\Resources\ForumReplies;

use App\Filament\Resources\ForumReplies\Pages\CreateForumReply;
use App\Filament\Resources\ForumReplies\Pages\EditForumReply;
use App\Filament\Resources\ForumReplies\Pages\ListForumReplies;
use App\Filament\Resources\ForumReplies\Pages\ViewForumReply;
use App\Filament\Resources\ForumReplies\Schemas\ForumReplyForm;
use App\Filament\Resources\ForumReplies\Schemas\ForumReplyInfolist;
use App\Filament\Resources\ForumReplies\Tables\ForumRepliesTable;
use App\Models\ForumReply;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ForumReplyResource extends Resource
{
    protected static ?string $model = ForumReply::class;

    protected static string|null|BackedEnum $navigationIcon = 'heroicon-o-chat-bubble-left-ellipsis';

    protected static ?string $navigationLabel = 'Réponses Forum';

    protected static string|null|\UnitEnum $navigationGroup = 'Contenu';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return ForumReplyForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ForumReplyInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ForumRepliesTable::configure($table);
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
            'index' => ListForumReplies::route('/'),
            'create' => CreateForumReply::route('/create'),
            'view' => ViewForumReply::route('/{record}'),
            'edit' => EditForumReply::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::whereDate('created_at', today())->count();
    }
}
