<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The contextual links between a service, the areas it serves and the landing
 * pages between them.
 *
 * Stored rather than computed on render for two reasons: the SEO tab's
 * checklist counts a page's internal links, and counting them would otherwise
 * mean rendering the page; and a generated link an editor has overridden has
 * to survive the next regeneration, which `is_generated` is for.
 *
 * The morph type columns are declared by hand at 160 characters rather than
 * through `morphs()`. The unique index spans both pairs and the context, and
 * at the default 255 that is 3060 bytes of utf8mb4 before the integers —
 * past InnoDB's 3072-byte key limit, so MySQL 8 would refuse the index while
 * MariaDB accepted it. The longest class name in the platform is 54
 * characters.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('internal_links', function (Blueprint $table): void {
            $table->id();

            $table->string('source_type', 160);
            $table->unsignedBigInteger('source_id');

            $table->string('target_type', 160);
            $table->unsignedBigInteger('target_id');

            // Translatable anchor text; null means the target's own name.
            $table->json('anchor')->nullable();

            // Which relationship produced it: service-area, area-service,
            // service-landing, and so on. Also what a regeneration replaces.
            $table->string('context', 60);

            $table->boolean('is_generated')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);

            $table->timestamps();

            $table->index(['source_type', 'source_id'], 'internal_links_source_index');
            $table->index(['target_type', 'target_id'], 'internal_links_target_index');

            $table->unique(
                ['source_type', 'source_id', 'target_type', 'target_id', 'context'],
                'internal_links_pair_unique',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('internal_links');
    }
};
