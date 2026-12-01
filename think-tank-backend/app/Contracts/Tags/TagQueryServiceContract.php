<?php

namespace App\Contracts\Tags;

use App\Models\Tag;
use Illuminate\Database\Eloquent\Collection;

interface TagQueryServiceContract
{
    public function all(array $filters = []): Collection;

    public function findForDisplay(Tag $tag): Tag;

    public function popular(int $limit = 20): Collection;
}