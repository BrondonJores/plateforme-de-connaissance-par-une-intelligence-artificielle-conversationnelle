<?php

namespace Tests\Unit\Services\Admin;

use App\Services\Admin\HorizonRuntimeService;
use Laravel\Horizon\Contracts\SupervisorRepository;
use Laravel\Horizon\Contracts\WorkloadRepository;
use Tests\TestCase;

class HorizonRuntimeServiceTest extends TestCase
{
    public function test_it_reports_running_supervisors_and_pending_jobs(): void
    {
        $service = new HorizonRuntimeService(
            new class implements SupervisorRepository
            {
                public function names()
                {
                    return ['master-1'];
                }

                public function all()
                {
                    return [
                        ['name' => 'master-1:supervisor-1'],
                    ];
                }

                public function find($name)
                {
                    return ['name' => $name];
                }

                public function get(array $names)
                {
                    return array_map(fn (string $name): array => ['name' => $name], $names);
                }

                public function longestActiveTimeout()
                {
                    return 60;
                }

                public function update($supervisor)
                {
                }

                public function forget($names)
                {
                }

                public function flushExpired()
                {
                }
            },
            new class implements WorkloadRepository
            {
                public function get()
                {
                    return [
                        ['name' => 'default', 'length' => 3, 'wait' => 0, 'processes' => 2, 'split_queues' => null],
                        ['name' => 'emails', 'length' => 1, 'wait' => 0, 'processes' => 1, 'split_queues' => null],
                    ];
                }
            },
        );

        $snapshot = $service->current();

        $this->assertTrue($snapshot['available']);
        $this->assertTrue($snapshot['is_running']);
        $this->assertSame(1, $snapshot['supervisor_count']);
        $this->assertSame(4, $snapshot['pending_jobs']);
        $this->assertSame(3, $snapshot['active_processes']);
        $this->assertSame(['default', 'emails'], $snapshot['queues']);
    }

    public function test_it_returns_safe_defaults_when_horizon_state_cannot_be_read(): void
    {
        $service = new HorizonRuntimeService(
            new class implements SupervisorRepository
            {
                public function names()
                {
                    throw new \RuntimeException('redis indisponible');
                }

                public function all()
                {
                    throw new \RuntimeException('redis indisponible');
                }

                public function find($name)
                {
                    throw new \RuntimeException('redis indisponible');
                }

                public function get(array $names)
                {
                    throw new \RuntimeException('redis indisponible');
                }

                public function longestActiveTimeout()
                {
                    throw new \RuntimeException('redis indisponible');
                }

                public function update($supervisor)
                {
                    throw new \RuntimeException('redis indisponible');
                }

                public function forget($names)
                {
                    throw new \RuntimeException('redis indisponible');
                }

                public function flushExpired()
                {
                    throw new \RuntimeException('redis indisponible');
                }
            },
            new class implements WorkloadRepository
            {
                public function get()
                {
                    throw new \RuntimeException('redis indisponible');
                }
            },
        );

        $snapshot = $service->current();

        $this->assertFalse($snapshot['available']);
        $this->assertFalse($snapshot['is_running']);
        $this->assertSame(0, $snapshot['supervisor_count']);
        $this->assertSame(0, $snapshot['pending_jobs']);
        $this->assertSame([], $snapshot['queues']);
        $this->assertSame('redis indisponible', $snapshot['error']);
    }
}
