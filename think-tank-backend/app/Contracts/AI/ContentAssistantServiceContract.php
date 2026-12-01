<?php

namespace App\Contracts\AI;

use App\Models\ForumTopic;
use App\Models\Publication;
use App\Models\ResearchProject;

interface ContentAssistantServiceContract
{
    public function isEnabled(): bool;

    public function improveText(string $text): ?string;

    public function generateResearchPlan(ResearchProject $project): ?string;

    public function summarizeForumTopic(ForumTopic $topic): ?string;

    public function suggestForumReply(ForumTopic $topic): ?string;

    public function recommendPublicationIds(Publication $publication, array $candidates, int $limit = 5): array;
}
