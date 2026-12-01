<?php

namespace App\Contracts\Admin;

interface SystemStatsServiceContract
{
    public function current(): array;
}