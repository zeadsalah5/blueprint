<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** Empty on purpose: the homepage keeps its H1 as the title until an editor writes another. */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('homepage.seo_title', ['ar' => '', 'en' => '']);
        $this->migrator->add('homepage.seo_description', ['ar' => '', 'en' => '']);
    }

    public function down(): void
    {
        $this->migrator->delete('homepage.seo_title');
        $this->migrator->delete('homepage.seo_description');
    }
};
