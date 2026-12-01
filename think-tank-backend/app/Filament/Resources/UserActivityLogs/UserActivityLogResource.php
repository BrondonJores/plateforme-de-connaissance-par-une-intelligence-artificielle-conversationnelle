<?php

namespace App\Filament\Resources\UserActivityLogs;

use App\Filament\Resources\UserActivityLogs\Pages\CreateUserActivityLog;
use App\Filament\Resources\UserActivityLogs\Pages\EditUserActivityLog;
use App\Filament\Resources\UserActivityLogs\Pages\ListUserActivityLogs;
use App\Filament\Resources\UserActivityLogs\Pages\ViewUserActivityLog;
use App\Filament\Resources\UserActivityLogs\Schemas\UserActivityLogForm;
use App\Filament\Resources\UserActivityLogs\Schemas\UserActivityLogInfolist;
use App\Filament\Resources\UserActivityLogs\Tables\UserActivityLogsTable;
use App\Models\UserActivityLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class UserActivityLogResource extends Resource
{
    protected static ?string $model = UserActivityLog::class;

    protected static string|null|BackedEnum $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationLabel = 'Logs d\'Activité';

    protected static string|null|\UnitEnum $navigationGroup = 'Système';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return UserActivityLogForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return UserActivityLogInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UserActivityLogsTable::configure($table);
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
            'index' => ListUserActivityLogs::route('/'),
            'create' => CreateUserActivityLog::route('/create'),
            'view' => ViewUserActivityLog::route('/{record}'),
            'edit' => EditUserActivityLog::route('/{record}/edit'),
        ];
    }
}
