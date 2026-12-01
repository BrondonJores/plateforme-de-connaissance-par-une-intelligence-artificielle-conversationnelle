<?php

namespace App\Filament\Resources\AIInsights;

use App\Filament\Resources\AIInsights\Pages\CreateAIInsight;
use App\Filament\Resources\AIInsights\Pages\EditAIInsight;
use App\Filament\Resources\AIInsights\Pages\ListAIInsights;
use App\Filament\Resources\AIInsights\Pages\ViewAIInsight;
use App\Filament\Resources\AIInsights\Schemas\AIInsightForm;
use App\Filament\Resources\AIInsights\Schemas\AIInsightInfolist;
use App\Filament\Resources\AIInsights\Tables\AIInsightsTable;
use App\Models\AIInsight;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class AIInsightResource extends Resource
{
    protected static ?string $model = AIInsight::class;

    protected static string|null|BackedEnum $navigationIcon = 'heroicon-o-light-bulb';

    protected static ?string $navigationLabel = 'Insights IA';

    protected static string|null|\UnitEnum $navigationGroup = 'Intelligence Artificielle';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return AIInsightForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return AIInsightInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AIInsightsTable::configure($table);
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
            'index' => ListAIInsights::route('/'),
            'create' => CreateAIInsight::route('/create'),
            'view' => ViewAIInsight::route('/{record}'),
            'edit' => EditAIInsight::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::where('is_validated', false)->count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }
}
