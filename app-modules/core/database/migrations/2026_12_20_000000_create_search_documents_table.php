<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The site's search index: one row per record per locale.
 *
 * A row rather than a query over the source tables, for three reasons. The
 * titles live in translatable JSON columns, so a `LIKE` against them would
 * match the other language's words and the key names too — the opposite of
 * the per-locale search the design asks for. The page groups four kinds of
 * record in one list, which is one query here and four there. And the index
 * carries the URL and the excerpt, so drawing a result loads no models.
 *
 * It is derived data: every row can be rebuilt from its record with
 * `scout:import`, which is why it carries no ulid and no soft delete.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('search_documents', function (Blueprint $table): void {
            $table->id();

            // Declared at 160 rather than the default 255: with the locale and
            // the id, a 255-character utf8mb4 column would put the unique key
            // past InnoDB's 3072-byte limit.
            $table->string('searchable_type', 160);
            $table->unsignedBigInteger('searchable_id');

            $table->string('type', 24);
            $table->string('locale', 5);

            $table->string('title');
            $table->string('excerpt', 500)->nullable();
            $table->mediumText('body');
            $table->string('url', 500);

            $table->timestamps();

            // One row per record per locale, so a re-index replaces rather
            // than duplicates, and a record that loses a translation loses
            // only that row.
            $table->unique(['searchable_type', 'searchable_id', 'locale'], 'search_documents_record_locale_unique');

            // The grouped query filters by locale and then by tab.
            $table->index(['locale', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('search_documents');
    }
};
