<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Brands, material categories and the materials catalogue.
 *
 * Prices are integer piasters and are cast through Money (CLAUDE.md: never
 * floats). They are nullable because a material can be catalogued before its
 * price is agreed, and because the public pages must show nothing rather than
 * a guess.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brands', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();

            $table->json('name');
            $table->string('slug')->unique();
            $table->json('description')->nullable();
            $table->string('website')->nullable();
            $table->string('country')->nullable();

            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);

            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_active', 'sort']);
        });

        Schema::create('material_categories', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();

            $table->json('name');
            $table->json('summary')->nullable();
            $table->string('slug')->unique();
            $table->string('icon')->nullable();

            // What a material in this category is measured in, used as the
            // default when adding one.
            $table->string('default_unit')->nullable();

            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);

            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_active', 'sort']);
        });

        Schema::create('materials', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();

            $table->foreignId('material_category_id')
                ->constrained('material_categories')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->foreignId('brand_id')
                ->nullable()
                ->constrained('brands')
                ->cascadeOnUpdate()
                ->nullOnDelete();

            $table->json('name');
            $table->json('description')->nullable();
            $table->string('slug')->unique();

            // economy | standard | premium | super_lux
            $table->string('quality_tier');
            $table->string('unit');

            // Integer piasters, nullable until a price is agreed.
            $table->unsignedBigInteger('price')->nullable();

            // Free-form specs an editor fills in: size, finish, origin.
            $table->json('specifications')->nullable();

            $table->string('status')->default('draft');
            $table->boolean('is_featured')->default(false);
            $table->unsignedSmallInteger('sort')->default(0);

            $table->timestamp('published_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['material_category_id', 'status']);
            $table->index(['quality_tier', 'status']);
            $table->index('brand_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('materials');
        Schema::dropIfExists('material_categories');
        Schema::dropIfExists('brands');
    }
};
