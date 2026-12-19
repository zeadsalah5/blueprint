<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Defaults for the crawler-facing settings.
 *
 * AI crawlers are allowed by default: the blueprint's whole GEO argument is
 * that being quotable in ChatGPT and Perplexity is the opening most
 * competitors in this market have left, and a site that blocks them by
 * accident never finds out what it missed. The owner can turn it off in one
 * click.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('seo.robots_extra', null);
        $this->migrator->add('seo.allow_ai_crawlers', true);
        $this->migrator->add('seo.publish_llms_txt', true);
    }

    public function down(): void
    {
        foreach (['robots_extra', 'allow_ai_crawlers', 'publish_llms_txt'] as $property) {
            $this->migrator->delete("seo.{$property}");
        }
    }
};
