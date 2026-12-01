<?php

namespace App\Filament\Resources\ProjectMilestones\Pages;

use App\Filament\Resources\ProjectMilestones\ProjectMilestoneResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditProjectMilestone extends EditRecord
{
    protected static string $resource = ProjectMilestoneResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
