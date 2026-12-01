<?php

namespace App\Services\Admin;

use App\Contracts\Admin\SystemStatsServiceContract;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class SystemStatsService implements SystemStatsServiceContract
{
    public function current(): array
    {
        return Cache::remember('admin:system-stats:v2', now()->addMinutes(5), function (): array {
            return [
                'database_size' => $this->resolveDatabaseSizeInMb(),
                'total_storage' => $this->resolvePublicStorageSizeInMb(),
                'php_version' => PHP_VERSION,
                'laravel_version' => app()->version(),
            ];
        });
    }

    private function resolveDatabaseSizeInMb(): ?float
    {
        try {
            $driver = DB::connection()->getDriverName();

            $size = match ($driver) {
                'pgsql' => DB::scalar('SELECT pg_database_size(current_database()) / 1024.0 / 1024.0'),
                'mysql', 'mariadb' => DB::scalar(
                    'SELECT SUM(data_length + index_length) / 1024 / 1024 FROM information_schema.TABLES WHERE table_schema = ?',
                    [DB::connection()->getDatabaseName()]
                ),
                default => null,
            };

            return $size === null ? null : round((float) $size, 2);
        } catch (Throwable $exception) {
            Log::warning('Unable to compute database size', [
                'driver' => DB::connection()->getDriverName(),
                'exception' => $exception::class,
            ]);

            return null;
        }
    }

    private function resolvePublicStorageSizeInMb(): ?float
    {
        try {
            $disk = Storage::disk('public');
            $totalBytes = 0;

            foreach ($disk->allFiles() as $path) {
                $totalBytes += (int) $disk->size($path);
            }

            return round($totalBytes / 1024 / 1024, 2);
        } catch (Throwable $exception) {
            Log::warning('Unable to compute public storage usage', [
                'disk' => 'public',
                'exception' => $exception::class,
            ]);

            return null;
        }
    }
}