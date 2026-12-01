<?php

declare(strict_types=1);

namespace App\Console\Commands;

use NunoMaduro\Collision\Adapters\Laravel\Commands\TestCommand as CollisionTestCommand;

class TestCommand extends CollisionTestCommand
{
    protected function binary()
    {
        $command = $this->usingPest()
            ? ($this->option('parallel') ? ['vendor/pestphp/pest/bin/pest', '--parallel'] : ['vendor/pestphp/pest/bin/pest'])
            : ($this->option('parallel') ? ['vendor/brianium/paratest/bin/paratest'] : ['vendor/phpunit/phpunit/phpunit']);

        if ('phpdbg' === PHP_SAPI && PHP_BINARY !== '') {
            return array_merge([PHP_BINARY, '-qrr'], $command);
        }

        if (PHP_BINARY !== '') {
            return array_merge([PHP_BINARY], $command);
        }

        $frankenphpBinary = base_path('frankenphp');

        if (DIRECTORY_SEPARATOR === '/' && is_file($frankenphpBinary) && is_executable($frankenphpBinary)) {
            return array_merge([$frankenphpBinary, 'php-cli'], $command);
        }

        $phpBinary = \php_binary();

        return array_merge([$phpBinary], $command);
    }
}