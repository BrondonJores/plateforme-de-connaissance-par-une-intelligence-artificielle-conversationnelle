<?php


namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class GeneralSettings extends Settings
{
    public string $site_name = 'Think Tank';

    public ?string $site_description = null;

    public ?string $site_logo = null;

    public bool $maintenance_mode = false;

    public bool $analytics_enabled = true;

    public int $max_upload_size = 10;

    public bool $enable_ai = true;

    public bool $enable_notifications = true;

    public static function group(): string
    {
        return 'general';
    }
}
