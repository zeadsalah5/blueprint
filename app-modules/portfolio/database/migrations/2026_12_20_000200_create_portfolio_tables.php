<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The work the company can show: projects, their photos by stage, and the
 * clients who agreed to be quoted.
 *
 * `projects_showcase`, not `projects`: the `projects` module owns execution
 * — phases, tasks, daily reports — and arrives in phase 10. This is the
 * public case study, which outlives the job and carries none of its money.
 *
 * `showcase_images` is a row per photo rather than media-library custom
 * properties, because each photo has a stage, a position within that stage
 * and a caption in two languages. A property bag gives none of those an
 * index or a form field.
 *
 * `testimonials` is one table, not a `reviews` table beside it (ADR 13).
 * Both `is_approved` and `has_consent` must be true before anything renders:
 * praise the client did not agree to publish is not proof, and the brand
 * rules forbid inventing it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects_showcase', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();

            // Where the work was done. Restricted on delete: an area with
            // published work in it should not disappear by accident.
            $table->foreignId('area_id')
                ->constrained('areas')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            // The headline service, for the breadcrumb and the category
            // chip. Every service involved is in `showcase_service`.
            $table->foreignId('service_id')
                ->constrained('services')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->foreignId('finishing_level_id')
                ->nullable()
                ->constrained('finishing_levels')
                ->cascadeOnUpdate()
                ->nullOnDelete();

            $table->json('title');
            $table->json('summary')->nullable();

            // The case-study prose: what the unit was like, what the client
            // needed, what was decided. Builder blocks, so the order is the
            // editor's within a template the page fixes.
            $table->json('body')->nullable();

            // Optional, and often the most useful part of a case study.
            $table->json('challenges')->nullable();
            $table->json('solutions')->nullable();

            $table->string('slug')->unique();

            $table->string('property_type', 32);

            // Square metres. An integer: nobody finishes half a metre, and a
            // float would print 120.00 on the page.
            $table->unsignedSmallInteger('area_sqm')->nullable();
            $table->unsignedSmallInteger('duration_weeks')->nullable();
            $table->unsignedSmallInteger('completed_year')->nullable();

            $table->string('status', 24)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->boolean('is_featured')->default(false);

            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'published_at']);
            // The three filters the projects board offers, and the area
            // lookup the landing-page publish gate runs on every check.
            $table->index(['area_id', 'status']);
            $table->index(['service_id', 'status']);
            $table->index(['property_type', 'status']);
            $table->index(['is_featured', 'status']);
        });

        Schema::create('showcase_service', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('projects_showcase_id')
                ->constrained('projects_showcase')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->foreignId('service_id')
                ->constrained('services')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->unsignedSmallInteger('sort')->default(0);

            $table->timestamps();

            $table->unique(['projects_showcase_id', 'service_id'], 'showcase_service_unique');
        });

        Schema::create('showcase_images', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();

            $table->foreignId('projects_showcase_id')
                ->constrained('projects_showcase')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            // before | during | after — the gallery's three tabs.
            $table->string('stage', 16);

            // Required of every photo, in both languages: an image with no
            // alt text fails the SEO checklist and is unreadable to anyone
            // using a screen reader.
            $table->json('alt');
            $table->json('caption')->nullable();

            $table->unsignedSmallInteger('sort')->default(0);

            $table->timestamps();

            $table->index(['projects_showcase_id', 'stage', 'sort'], 'showcase_images_gallery_index');
        });

        Schema::create('testimonials', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();

            // Tied to real work and a real customer. Both nullable only
            // because a customer record may be removed under a data request;
            // a testimonial with neither is not publishable (see the model).
            $table->foreignId('projects_showcase_id')
                ->nullable()
                ->constrained('projects_showcase')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->foreignId('customer_id')
                ->nullable()
                ->constrained('customers')
                ->cascadeOnUpdate()
                ->nullOnDelete();

            // What the client is called on the page. Often a first name and
            // an initial, which is itself part of the consent.
            $table->string('display_name');
            $table->json('body');

            // 1-5, and optional: a quote without a star rating is still
            // proof, and an invented rating is not.
            $table->unsignedTinyInteger('rating')->nullable();

            // Both required before anything renders (ADR 13).
            $table->boolean('is_approved')->default(false);
            $table->boolean('has_consent')->default(false);
            $table->timestamp('consent_recorded_at')->nullable();

            $table->unsignedSmallInteger('sort')->default(0);

            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_approved', 'has_consent', 'sort'], 'testimonials_publishable_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('testimonials');
        Schema::dropIfExists('showcase_images');
        Schema::dropIfExists('showcase_service');
        Schema::dropIfExists('projects_showcase');
    }
};
