<?php

namespace App\Filament\Resources\ResearchProjects\Tables;

use App\Contracts\AI\ContentAssistantServiceContract;
use App\Models\ResearchProject;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ResearchProjectsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label('Titre')
                    ->searchable()
                    ->sortable()
                    ->limit(50),

                TextColumn::make('status')
                    ->label('Statut')
                    ->badge()
                    ->colors([
                        'warning' => 'planning',
                        'success' => 'active',
                        'info' => 'completed',
                        'danger' => 'paused',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'planning' => 'Planification',
                        'active' => 'Actif',
                        'completed' => 'Terminé',
                        'paused' => 'En pause',
                    }),

                TextColumn::make('coordinator.full_name')
                    ->label('Coordinateur')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('members_count')
                    ->label('Membres')
                    ->counts('members')
                    ->sortable(),

                TextColumn::make('progress')
                    ->label('Progression')
                    ->suffix('%')
                    ->sortable(),

                TextColumn::make('start_date')
                    ->label('Début')
                    ->date('d/m/Y')
                    ->sortable(),

                TextColumn::make('end_date')
                    ->label('Fin')
                    ->date('d/m/Y')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'planning' => 'Planification',
                        'active' => 'Actif',
                        'completed' => 'Terminé',
                        'paused' => 'En pause',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('generate_plan')
                    ->label('Générer un plan IA')
                    ->icon('heroicon-o-document-chart-bar')
                    ->modalHeading('Plan de recherche généré')
                    ->modalWidth('4xl')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Fermer')
                    ->modalContent(function (ResearchProject $record) {
                        $plan = app(ContentAssistantServiceContract::class)->generateResearchPlan($record);

                        if ($plan === null) {
                            return view('filament.pages.no-analysis', [
                                'title' => 'Plan indisponible',
                                'description' => 'L’IA n’a pas pu générer de plan pour ce projet de recherche.',
                            ]);
                        }

                        return view('filament.pages.research-plan', [
                            'project' => $record,
                            'plan' => $plan,
                        ]);
                    })
                    ->visible(fn (): bool => app(ContentAssistantServiceContract::class)->isEnabled()),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
