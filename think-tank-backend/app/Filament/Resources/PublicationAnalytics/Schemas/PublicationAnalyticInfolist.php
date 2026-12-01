<?php

namespace App\Filament\Resources\PublicationAnalytics\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class PublicationAnalyticInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('publication.title')
                    ->label('Publication'),
                TextEntry::make('date')
                    ->date(),
                TextEntry::make('views')
                    ->numeric(),
                TextEntry::make('shares')
                    ->numeric(),
                TextEntry::make('average_read_time')
                    ->numeric(),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
