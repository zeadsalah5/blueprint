<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Service categories, services, their features, and the finishing levels.
 *
 * Portable schema builder only — the same file runs on MariaDB locally and
 * MySQL 8 in CI (ADR 25). Translatable text is a json column; the slug is a
 * single Latin string with a real unique index (ADR 26).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_categories', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();

            $table->json('name');
            $table->json('summary')->nullable();
            $table->string('slug')->unique();

            $table->string('icon')->nullable();      // Lucide icon name
            $table->string('status')->default('draft');
            $table->unsignedSmallInteger('sort')->default(0);

            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'sort']);
        });

        Schema::create('services', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();

            $table->foreignId('service_category_id')
                ->constrained('service_categories')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->json('name');
            $table->json('summary')->nullable();
            $table->string('slug')->unique();

            // Filament Builder blocks: overview, included checklist, stages,
            // materials, levels, FAQs. Templates fix the order; empty optional
            // blocks are not rendered.
            $table->json('body')->nullable();

            // Nullable because "from X per m²" is only shown once the company
            // has a real figure. Integer piasters, never a float (CLAUDE.md).
            $table->unsignedBigInteger('starting_price')->nullable();
            $table->string('price_unit')->nullable();

            $table->string('card_variant')->default('standard');
            $table->boolean('is_featured')->default(false);
            $table->string('status')->default('draft');
            $table->unsignedSmallInteger('sort')->default(0);

            $table->timestamp('published_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'sort']);
            $table->index(['service_category_id', 'status']);
            $table->index('is_featured');
        });

        Schema::create('service_features', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();

            $table->foreignId('service_id')
                ->constrained('services')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->json('title');
            $table->json('description')->nullable();
            $table->string('icon')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);

            $table->timestamps();

            $table->index(['service_id', 'sort']);
        });

        Schema::create('finishing_levels', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();

            // economy | standard | premium | super_lux - matches QualityTier
            $table->string('key')->unique();
            $table->json('name');
            $table->json('summary')->nullable();

            // Checklist of what the level includes, as translatable arrays.
            $table->json('included')->nullable();

            $table->string('slug')->unique();
            // No price column: rates belong to price_rules in phase 07 (ADR 11).
            $table->unsignedSmallInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->index(['is_active', 'sort']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('finishing_levels');
        Schema::dropIfExists('service_features');
        Schema::dropIfExists('services');
        Schema::dropIfExists('service_categories');
    }
};
