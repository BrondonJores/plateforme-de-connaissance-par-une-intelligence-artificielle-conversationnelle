<?php

namespace Tests\Unit\Services\Admin;

use App\Services\Admin\SystemStatsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SystemStatsServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        Storage::fake('public');
    }

    protected function tearDown(): void
    {
        Cache::flush();

        parent::tearDown();
    }

    public function test_it_returns_runtime_storage_and_database_stats(): void
    {
        Storage::disk('public')->put('reports/report-a.bin', str_repeat('a', 1024 * 1024));
        Storage::disk('public')->put('reports/report-b.bin', str_repeat('b', 512 * 1024));

        $stats = (new SystemStatsService())->current();

        $this->assertNull($stats['database_size']);
        $this->assertSame(1.5, $stats['total_storage']);
        $this->assertSame(PHP_VERSION, $stats['php_version']);
        $this->assertSame(app()->version(), $stats['laravel_version']);
    }
}