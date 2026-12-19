<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row of editor-owned SEO per public record.
 *
 * Every column is nullable and every one of them is an override: with no row
 * at all the page still renders a correct title, description and canonical
 * from the record itself. That is deliberate — an editor should be able to
 * publish a service without opening the SEO tab, and the tab should only ever
 * hold what they chose to say differently.
 *
 * `keyword_cluster_id` is unique, which is how "one owning URL per cluster"
 * (docs/blueprint.md section 5) becomes a database constraint instead of a
 * convention. MySQL and MariaDB both allow many NULLs in a unique index, so
 * the pages that claim no cluster are unaffected.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('keyword_clusters', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();

            $table->string('locale', 5);
            $table->string('name');

            // The phrases this cluster owns. A list, not a map: the order an
            // editor put them in is the priority order they read it in
            // (ADR 35).
            $table->json('keywords');

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->unique(['locale', 'name']);
        });

        Schema::create('seo_meta', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();

            $table->morphs('seoable');

            // Translatable overrides (spatie/laravel-translatable JSON).
            $table->json('title')->nullable();
            $table->json('description')->nullable();

            // An absolute URL only when the editor deliberately points
            // somewhere else; otherwise the page canonicalises to itself.
            $table->string('canonical')->nullable();

            // "index,follow" and friends. Null means the engine decides from
            // the record's publish state, which is the right answer almost
            // always.
            $table->string('robots', 64)->nullable();

            // Raw JSON-LD merged over the generated graph, for the rare page
            // that needs a property the builders do not emit.
            $table->json('schema_overrides')->nullable();

            $table->foreignId('keyword_cluster_id')
                ->nullable()
                ->unique()
                ->constrained('keyword_clusters')
                ->cascadeOnUpdate()
                ->nullOnDelete();

            $table->timestamps();

            // One row per record.
            $table->unique(['seoable_type', 'seoable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_meta');
        Schema::dropIfExists('keyword_clusters');
    }
};
