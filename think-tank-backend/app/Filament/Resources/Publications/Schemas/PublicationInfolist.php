<?php

namespace App\Filament\Resources\Publications\Schemas;

use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PublicationInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                Section::make("Informations principales")
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                ImageEntry::make('cover_image')
                                    ->placeholder('-'),
                            ]),
                        Grid::make(2)
                            ->schema([
                                TextEntry::make('title'),
                                TextEntry::make('slug'),
                                TextEntry::make('abstract')
                                    ->placeholder('-')
                                    ->columnSpanFull(),
                                TextEntry::make('content')
                                    ->columnSpanFull(),
                            ]),

                    ]),

                Section::make('Métadonnées')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextEntry::make('author.first_name')
                                    ->label('Author'),
                                TextEntry::make('category.name')
                                    ->label('Category')
                                    ->placeholder('-'),
                                TextEntry::make('status'),
                            ]),
                        Grid::make(2)
                            ->schema([
                                TextEntry::make('publish_date')
                                    ->dateTime()
                                    ->placeholder('-'),
                                TextEntry::make('created_at')
                                    ->dateTime()
                                    ->placeholder('-'),
                                TextEntry::make('updated_at')
                                    ->dateTime()
                                    ->placeholder('-'),
                            ]),

                    ]),

                Section::make('IA & Analytics')
                    ->schema([
                        TextEntry::make('ai_summary')
                            ->placeholder('-')
                            ->columnSpanFull(),
                        TextEntry::make('views_count')
                            ->numeric(),
                    ]),

                Section::make('Fichiers')
                    ->schema([
                        TextEntry::make('file_attachment')
                            ->placeholder('-'),
                    ]),
            ]);
    }
}
