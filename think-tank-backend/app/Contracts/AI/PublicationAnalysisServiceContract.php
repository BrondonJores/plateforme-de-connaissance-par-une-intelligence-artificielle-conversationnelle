<?php

namespace App\Contracts\AI;

use App\Models\Publication;

interface PublicationAnalysisServiceContract
{
    public function isEnabled(): bool;

    public function analyze(Publication $publication, int $userId): array;
}
