<?php

namespace App\Filament\Resources\AITrainingData;

use App\Filament\Resources\AITrainingData\Pages\CreateAITrainingData;
use App\Filament\Resources\AITrainingData\Pages\EditAITrainingData;
use App\Filament\Resources\AITrainingData\Pages\ListAITrainingData;
use App\Filament\Resources\AITrainingData\Pages\ViewAITrainingData;
use App\Filament\Resources\AITrainingData\Schemas\AITrainingDataForm;
use App\Filament\Resources\AITrainingData\Schemas\AITrainingDataInfolist;
use App\Filament\Resources\AITrainingData\Tables\AITrainingDataTable;
use App\Models\AITrainingData;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class AITrainingDataResource extends Resource
{
    protected static ?string $model = AITrainingData::class;

    protected static string|null|BackedEnum $navigationIcon = 'heroicon-o-beaker';

    protected static ?string $navigationLabel = 'Données d\'Entraînement IA';

    protected static string|null|\UnitEnum $navigationGroup = 'Intelligence Artificielle';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return AITrainingDataForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return AITrainingDataInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AITrainingDataTable::configure($table);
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
            'index' => ListAITrainingData::route('/'),
            'create' => CreateAITrainingData::route('/create'),
            'view' => ViewAITrainingData::route('/{record}'),
            'edit' => EditAITrainingData::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::whereNull('user_feedback')->count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'info';
    }
}
