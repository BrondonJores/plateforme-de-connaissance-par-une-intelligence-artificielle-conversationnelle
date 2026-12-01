<?php

namespace App\Services\Tags;

use App\Contracts\Tags\TagManagementServiceContract;
use App\Models\Tag;
use Illuminate\Support\Facades\DB;

class TagManagementService implements TagManagementServiceContract
{
    public function create(array $attributes): Tag
    {
        return Tag::create($attributes);
    }

    public function update(Tag $tag, array $attributes): Tag
    {
        $tag->update($attributes);

        return $tag->fresh();
    }

    public function delete(Tag $tag): void
    {
        DB::transaction(function () use ($tag) {
            $tag->publications()->detach();
            $tag->delete();
        });
    }
}