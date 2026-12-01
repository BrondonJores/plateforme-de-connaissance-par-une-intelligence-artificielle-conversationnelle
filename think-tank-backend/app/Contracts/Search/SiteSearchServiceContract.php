<?php

namespace App\Contracts\Search;

interface SiteSearchServiceContract
{
    public function search(?string $query, array $limits = []): array;
}