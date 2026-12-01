<?php

namespace App\Filament\Resources\Publications\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class PublicationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Informations principales')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('title')
                                    ->label('Titre')
                                    ->required()
                                    ->maxLength(255)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(fn ($state, callable $set) =>
                                    $set('slug', Str::slug($state) . '-' . time())
                                    ),

                                TextInput::make('slug')
                                    ->label('Slug')
                                    ->required()
                                    ->maxLength(255)
                                    ->unique(ignoreRecord: true),
                            ]),

                        Textarea::make('abstract')
                            ->label('Résumé')
                            ->rows(3)
                            ->maxLength(1000),

                        RichEditor::make('content')
                            ->label('Contenu')
                            ->required()
                            ->columnSpanFull()
                            ->fileAttachmentsDisk('public')
                            ->fileAttachmentsDirectory('uploads'),
                    ]),

                Section::make('Métadonnées')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Select::make('author_id')
                                    ->label('Auteur')
                                    ->relationship('author', 'username')
                                    ->searchable()
                                    ->preload()
                                    ->default(fn () => auth()->id())
                                    ->required(),

                                Select::make('category_id')
                                    ->label('Catégorie')
                                    ->relationship('category', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->required()
                                    ->createOptionForm([
                                        TextInput::make('name')
                                            ->required(),
                                        Textarea::make('description'),
                                    ]),
                            ]),

                        Grid::make(2)
                            ->schema([
                                Select::make('status')
                                    ->label('Statut')
                                    ->options([
                                        'draft' => 'Brouillon',
                                        'under_review' => 'En révision',
                                        'published' => 'Publié',
                                        'archived' => 'Archivé',
                                    ])
                                    ->default('draft')
                                    ->required(),

                                DateTimePicker::make('publish_date')
                                    ->label('Date de publication')
                                    ->nullable(),
                            ]),

                        Select::make('coAuthors')
                            ->label('Co-auteurs')
                            ->relationship('coAuthors', 'username')
                            ->multiple()
                            ->searchable()
                            ->preload(),

                        Select::make('tags')
                            ->label('Tags')
                            ->relationship('tags', 'name')
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->createOptionForm([
                                TextInput::make('name')
                                    ->required(),
                            ]),
                    ]),

                Section::make('Fichiers')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                FileUpload::make('cover_image')
                                    ->label('Image de couverture')
                                    ->image()
                                    ->directory('publications/covers')
                                    ->imageEditor()
                                    ->maxSize(5120),

                                FileUpload::make('file_attachment')
                                    ->label('Fichier joint (PDF)')
                                    ->acceptedFileTypes(['application/pdf'])
                                    ->directory('publications/files')
                                    ->maxSize(10240),
                            ]),
                    ]),

                Section::make('IA & Analytics')
                    ->schema([
                        Textarea::make('ai_summary')
                            ->label('Résumé IA')
                            ->rows(2)
                            ->disabled()
                            ->dehydrated(false),

                        TextInput::make('views_count')
                            ->label('Nombre de vues')
                            ->numeric()
                            ->disabled()
                            ->dehydrated(false),
                    ])
                    ->collapsible()
                    ->collapsed(),
            ]);
    }
}
