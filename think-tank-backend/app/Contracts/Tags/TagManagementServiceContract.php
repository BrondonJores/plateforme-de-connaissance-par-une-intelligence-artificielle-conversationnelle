<?php

namespace App\Contracts\Tags;

use App\Models\Tag;

interface TagManagementServiceContract
{
    public function create(array $attributes): Tag;

    public function update(Tag $tag, array $attributes): Tag;

    public function delete(Tag $tag): void;
}