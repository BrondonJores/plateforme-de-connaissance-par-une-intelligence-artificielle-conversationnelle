<?php

namespace App\Contracts\AI;

interface AssistantActionRouterContract
{
    public function resolve(string , array  = [], array  = []): array;
}
