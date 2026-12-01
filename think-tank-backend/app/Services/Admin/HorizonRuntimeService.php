<?php

namespace App\Services\Admin;

use Laravel\Horizon\Contracts\SupervisorRepository;
use Laravel\Horizon\Contracts\WorkloadRepository;
use Throwable;

class HorizonRuntimeService
{
    public function __construct(
        private readonly SupervisorRepository $supervisors,
        private readonly WorkloadRepository $workloads,
    ) {
    }

    public function current(): array
    {
        try {
            $supervisors = collect($this->supervisors->all());
            $workloads = collect($this->workloads->get());

            return [
                'available' => true,
                'is_running' => $supervisors->isNotEmpty(),
                'supervisor_count' => $supervisors->count(),
                'pending_jobs' => (int) $workloads->sum(fn (array $queue): int => (int) ($queue['length'] ?? 0)),
                'active_processes' => (int) $workloads->sum(fn (array $queue): int => (int) ($queue['processes'] ?? 0)),
                'queues' => $workloads
                    ->pluck('name')
                    ->filter(fn ($name): bool => is_string($name) && $name !== '')
                    ->values()
                    ->all(),
                'error' => null,
            ];
        } catch (Throwable $exception) {
            return [
                'available' => false,
                'is_running' => false,
                'supervisor_count' => 0,
                'pending_jobs' => 0,
                'active_processes' => 0,
                'queues' => [],
                'error' => $exception->getMessage(),
            ];
        }
    }
}
