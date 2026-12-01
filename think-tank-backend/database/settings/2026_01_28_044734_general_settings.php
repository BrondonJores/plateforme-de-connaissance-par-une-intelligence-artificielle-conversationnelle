<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('general.site_name', 'Think Tank');
        $this->migrator->add('general.site_description', null);
        $this->migrator->add('general.site_logo', null);
        $this->migrator->add('general.maintenance_mode', false);
        $this->migrator->add('general.analytics_enabled', true);
        $this->migrator->add('general.max_upload_size', 10);
        $this->migrator->add('general.enable_ai', true);
        $this->migrator->add('general.enable_notifications', true);
    }

    public function down(): void
    {
        $this->migrator->delete('general.site_name');
        $this->migrator->delete('general.site_description');
        $this->migrator->delete('general.site_logo');
        $this->migrator->delete('general.maintenance_mode');
        $this->migrator->delete('general.analytics_enabled');
        $this->migrator->delete('general.max_upload_size');
        $this->migrator->delete('general.enable_ai');
        $this->migrator->delete('general.enable_notifications');
    }
};
