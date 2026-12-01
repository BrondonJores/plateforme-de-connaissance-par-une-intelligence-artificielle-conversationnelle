<?php

namespace App\Filament\Resources\ProjectMilestones;

use App\Filament\Resources\ProjectMilestones\Pages\CreateProjectMilestone;
use App\Filament\Resources\ProjectMilestones\Pages\EditProjectMilestone;
use App\Filament\Resources\ProjectMilestones\Pages\ListProjectMilestones;
use App\Filament\Resources\ProjectMilestones\Pages\ViewProjectMilestone;
use App\Filament\Resources\ProjectMilestones\Schemas\ProjectMilestoneForm;
use App\Filament\Resources\ProjectMilestones\Schemas\ProjectMilestoneInfolist;
use App\Filament\Resources\ProjectMilestones\Tables\ProjectMilestonesTable;
use App\Models\ProjectMilestone;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ProjectMilestoneResource extends Resource
{
    protected static ?string $model = ProjectMilestone::class;

    protected static string|null|BackedEnum $navigationIcon = 'heroicon-o-flag';

    protected static ?string $navigationLabel = 'Jalons de Projet';

    protected static string|null|\UnitEnum $navigationGroup = 'Contenu';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return ProjectMilestoneForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ProjectMilestoneInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ProjectMilestonesTable::configure($table);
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
            'index' => ListProjectMilestones::route('/'),
            'create' => CreateProjectMilestone::route('/create'),
            'view' => ViewProjectMilestone::route('/{record}'),
            'edit' => EditProjectMilestone::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        $overdue = static::getModel()::where('due_date', '<', now())
            ->where('status', '!=', 'completed')
            ->count();

        return $overdue > 0 ? (string) $overdue : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }
}
