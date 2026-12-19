<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Service x area landing pages — /services/{service}/{area}.
 *
 * No slug column: the URL is the two records' own slugs, so a landing page
 * cannot drift out of step with the pages it sits between, and renaming
 * either one is already handled by the redirect that rename creates.
 *
 * `intro` is translatable prose and goes through spatie/laravel-translatable.
 * `facts`, `steps` and `faqs` are ordered lists of translated items, which
 * that package cannot express, so each is one JSON document whose items carry
 * flat per-locale keys and whose order is the array's (ADR 35, ADR 37) —
 * exactly the shape `areas.notes` already uses.
 *
 * The publish gate lives in `PublishLandingPage`, not here: a check that only
 * the database enforced could not explain itself to an editor.
 *
 * The table is in `catalog` rather than `seo`, where docs/blueprint.md lists
 * it, because it has real foreign keys to `services` and `areas` and the
 * model that owns it must be able to name them — which `seo` may not do
 * (ADR 43).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('landing_pages', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();

            $table->foreignId('service_id')
                ->constrained('services')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->foreignId('area_id')
                ->constrained('areas')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            // The page's own words. The gate counts them, and refuses under
            // 300: that is the difference between a local page and a
            // doorway page.
            $table->json('intro')->nullable();

            // The "عند التشطيب في …" fact box: label/value per locale.
            $table->json('facts')->nullable();

            // The steps timeline, where an item may be flagged as local to
            // this area (the compound-permits step, say).
            $table->json('steps')->nullable();

            $table->json('faqs')->nullable();

            $table->string('status')->default('draft');
            $table->timestamp('published_at')->nullable();

            // What the similarity check measured when the page was last
            // assessed, so the admin can show it without recomputing against
            // every other page on every form render.
            $table->unsignedTinyInteger('similarity_percent')->nullable();
            $table->timestamp('checked_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['service_id', 'area_id']);
            $table->index(['status', 'published_at']);
        });

        // Phase 02 left this column nullable and unconstrained because the
        // table it points at did not exist yet.
        Schema::table('area_service', function (Blueprint $table): void {
            $table->foreign('landing_page_id')
                ->references('id')
                ->on('landing_pages')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('area_service', function (Blueprint $table): void {
            $table->dropForeign(['landing_page_id']);
        });

        Schema::dropIfExists('landing_pages');
    }
};
