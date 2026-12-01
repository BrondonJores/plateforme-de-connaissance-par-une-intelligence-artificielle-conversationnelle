<?php

namespace App\Filament\Resources\PollVotes;

use App\Filament\Resources\PollVotes\Pages\CreatePollVote;
use App\Filament\Resources\PollVotes\Pages\EditPollVote;
use App\Filament\Resources\PollVotes\Pages\ListPollVotes;
use App\Filament\Resources\PollVotes\Pages\ViewPollVote;
use App\Filament\Resources\PollVotes\Schemas\PollVoteForm;
use App\Filament\Resources\PollVotes\Schemas\PollVoteInfolist;
use App\Filament\Resources\PollVotes\Tables\PollVotesTable;
use App\Models\PollVote;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class PollVoteResource extends Resource
{
    protected static ?string $model = PollVote::class;

    protected static string|null|BackedEnum $navigationIcon = 'heroicon-o-hand-raised';

    protected static ?string $navigationLabel = 'Votes de Sondage';

    protected static string|null|\UnitEnum $navigationGroup = 'Contenu';

    protected static ?int $navigationSort = 9;

    public static function form(Schema $schema): Schema
    {
        return PollVoteForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return PollVoteInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PollVotesTable::configure($table);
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
            'index' => ListPollVotes::route('/'),
            'create' => CreatePollVote::route('/create'),
            'view' => ViewPollVote::route('/{record}'),
            'edit' => EditPollVote::route('/{record}/edit'),
        ];
    }
}
