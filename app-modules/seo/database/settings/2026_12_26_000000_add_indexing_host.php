<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** Null means nothing here may be indexed, which is the right start for every deployment. */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('seo.indexing_host', null);
    }

    public function down(): void
    {
        $this->migrator->delete('seo.indexing_host');
    }
};
