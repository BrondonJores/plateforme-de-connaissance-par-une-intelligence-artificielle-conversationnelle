<?php

namespace App\Contracts\Analytics;

interface AdminAnalyticsServiceContract
{
    public function dashboard(): array;

    public function publications(int $period): array;

    public function activity(int $period): array;

    public function events(): array;
}