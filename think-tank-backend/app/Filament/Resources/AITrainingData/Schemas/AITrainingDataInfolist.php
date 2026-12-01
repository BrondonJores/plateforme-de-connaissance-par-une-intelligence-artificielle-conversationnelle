<?php

namespace App\Filament\Resources\AITrainingData\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class AITrainingDataInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('query')
                    ->columnSpanFull(),
                TextEntry::make('expected_response')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('actual_response')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('user_feedback')
                    ->placeholder('-'),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
