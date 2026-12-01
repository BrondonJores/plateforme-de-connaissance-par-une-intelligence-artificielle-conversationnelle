<?php

namespace App\Filament\Resources\ProjectMilestones\Pages;

use App\Filament\Resources\ProjectMilestones\ProjectMilestoneResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewProjectMilestone extends ViewRecord
{
    protected static string $resource = ProjectMilestoneResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
