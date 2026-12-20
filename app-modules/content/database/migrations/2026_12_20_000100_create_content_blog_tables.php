<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The blog: categories, authors, posts and the services a post relates to.
 *
 * `post_categories`, not `blog_categories`: docs/blueprint.md section 4 names
 * it, and it reads with `posts`. The URL is `/blog/category/{slug}` either way
 * (ADR 8), so the table name is free to follow the model.
 *
 * `authors` is an E-E-A-T requirement, not decoration — blueprint section 5
 * asks for a named engineer behind every article. It is its own table rather
 * than a flag on `users` because an author is public and a user is staff: the
 * two have different lifetimes, and most users will never be authors.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('post_categories', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();

            $table->json('name');
            $table->json('description')->nullable();
            // One shared Latin slug for both locales (ADR 26).
            $table->string('slug')->unique();

            // A Lucide name, as the catalogue stores them.
            $table->string('icon', 48)->nullable();

            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);

            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_active', 'sort']);
        });

        Schema::create('authors', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();

            // The staff member behind the byline, when there is one. Nullable
            // and nulled on delete: removing an employee's login must not
            // take their articles' byline with it.
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->cascadeOnUpdate()
                ->nullOnDelete();

            $table->json('name');
            $table->json('role')->nullable();
            $table->json('bio')->nullable();

            // "Credentials" in the E-E-A-T sense: degrees, licences, years.
            // A list, so its order is the editor's (ADR 35).
            $table->json('credentials')->nullable();

            $table->string('slug')->unique();

            $table->boolean('is_active')->default(true);

            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('posts', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();

            // Restricted rather than cascaded: deleting a category with
            // articles in it should fail loudly, not silently delete them.
            $table->foreignId('post_category_id')
                ->constrained('post_categories')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->foreignId('author_id')
                ->nullable()
                ->constrained('authors')
                ->cascadeOnUpdate()
                ->nullOnDelete();

            $table->json('title');
            $table->json('excerpt')->nullable();

            // Filament Builder blocks. The template fixes the order of the
            // page; this is the order of the article's own body.
            $table->json('body')->nullable();

            $table->string('slug')->unique();

            // Derived from the body on save, so the card and the meta line do
            // not each recount the words.
            $table->unsignedSmallInteger('reading_minutes')->default(0);

            $table->string('status', 24)->default('draft');
            $table->timestamp('published_at')->nullable();

            // The one article the blog home leads with.
            $table->boolean('is_featured')->default(false);

            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'published_at']);
            $table->index(['post_category_id', 'status']);
            $table->index(['is_featured', 'status']);
        });

        Schema::create('post_service', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('post_id')
                ->constrained('posts')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->foreignId('service_id')
                ->constrained('services')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->unsignedSmallInteger('sort')->default(0);

            $table->timestamps();

            $table->unique(['post_id', 'service_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_service');
        Schema::dropIfExists('posts');
        Schema::dropIfExists('authors');
        Schema::dropIfExists('post_categories');
    }
};
