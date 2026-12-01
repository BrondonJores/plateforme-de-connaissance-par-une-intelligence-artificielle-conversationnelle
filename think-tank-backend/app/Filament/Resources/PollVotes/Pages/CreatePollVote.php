<?php

namespace App\Filament\Resources\PollVotes\Pages;

use App\Filament\Resources\PollVotes\PollVoteResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePollVote extends CreateRecord
{
    protected static string $resource = PollVoteResource::class;
}
