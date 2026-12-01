<?php

namespace App\Filament\Resources\PublicationAnalytics;

use App\Filament\Resources\PublicationAnalytics\Pages\CreatePublicationAnalytic;
use App\Filament\Resources\PublicationAnalytics\Pages\EditPublicationAnalytic;
use App\Filament\Resources\PublicationAnalytics\Pages\ListPublicationAnalytics;
use App\Filament\Resources\PublicationAnalytics\Pages\ViewPublicationAnalytic;
use App\Filament\Resources\PublicationAnalytics\Schemas\PublicationAnalyticForm;
use App\Filament\Resources\PublicationAnalytics\Schemas\PublicationAnalyticInfolist;
use App\Filament\Resources\PublicationAnalytics\Tables\PublicationAnalyticsTable;
use App\Models\PublicationAnalytic;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class PublicationAnalyticResource extends Resource
{
    protected static ?string $model = PublicationAnalytic::class;

    protected static string|null|BackedEnum $navigationIcon = 'heroicon-o-chart-bar-square';

    protected static ?string $navigationLabel = 'Analyse de publications';

    protected static string|null|\UnitEnum $navigationGroup = 'Statistiques';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return PublicationAnalyticForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return PublicationAnalyticInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PublicationAnalyticsTable::configure($table);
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
            'index' => ListPublicationAnalytics::route('/'),
            'create' => CreatePublicationAnalytic::route('/create'),
            'view' => ViewPublicationAnalytic::route('/{record}'),
            'edit' => EditPublicationAnalytic::route('/{record}/edit'),
        ];
    }
}
