<?php

namespace App\Filament\Resources\PollOptions;

use App\Filament\Resources\PollOptions\Pages\CreatePollOption;
use App\Filament\Resources\PollOptions\Pages\EditPollOption;
use App\Filament\Resources\PollOptions\Pages\ListPollOptions;
use App\Filament\Resources\PollOptions\Pages\ViewPollOption;
use App\Filament\Resources\PollOptions\Schemas\PollOptionForm;
use App\Filament\Resources\PollOptions\Schemas\PollOptionInfolist;
use App\Filament\Resources\PollOptions\Tables\PollOptionsTable;
use App\Models\PollOption;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class PollOptionResource extends Resource
{
    protected static ?string $model = PollOption::class;

    protected static string|null|BackedEnum $navigationIcon = 'heroicon-o-list-bullet';

    protected static ?string $navigationLabel = 'Options de Sondage';

    protected static string|null|\UnitEnum $navigationGroup = 'Contenu';

    protected static ?int $navigationSort = 8;

    public static function form(Schema $schema): Schema
    {
        return PollOptionForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return PollOptionInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PollOptionsTable::configure($table);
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
            'index' => ListPollOptions::route('/'),
            'create' => CreatePollOption::route('/create'),
            'view' => ViewPollOption::route('/{record}'),
            'edit' => EditPollOption::route('/{record}/edit'),
        ];
    }
}
