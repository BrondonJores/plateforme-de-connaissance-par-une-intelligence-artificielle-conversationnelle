<?php

namespace App\Contracts\AI;

use App\Models\Publication;

interface PublicationSummaryServiceContract
{
    public function generateFor(Publication $publication, int $userId): array;
}