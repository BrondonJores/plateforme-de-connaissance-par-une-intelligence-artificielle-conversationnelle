<?php

namespace App\Filament\Resources\ForumReplies\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class ForumReplyInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('topic.title')
                    ->label('Topic'),
                TextEntry::make('user.id')
                    ->label('User'),
                TextEntry::make('content')
                    ->columnSpanFull(),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
