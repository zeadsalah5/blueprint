<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The areas tree and the service x area pivot.
 *
 * ADR 27: a plain parent_id self-reference, no nested set and no recursive
 * CTE. `level` is stored so the common queries ("all governorates", "cities
 * under Cairo") are one indexed read instead of a tree walk.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('areas', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();

            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('areas')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->json('name');
            $table->json('intro')->nullable();
            // One shared Latin slug for both locales (ADR 26).
            $table->string('slug')->unique();

            $table->string('level');   // governorate | city | district

            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            // Seeded false for every node (ADR 29): the company activates only
            // the coverage it can really deliver.
            $table->boolean('is_active')->default(false);
            $table->unsignedSmallInteger('sort')->default(0);

            $table->timestamps();
            $table->softDeletes();

            $table->index(['parent_id', 'sort']);
            $table->index(['level', 'is_active']);
        });

        Schema::create('area_service', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('area_id')
                ->constrained('areas')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->foreignId('service_id')
                ->constrained('services')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            // Whether this service is offered in this area at all.
            $table->boolean('is_active')->default(false);

            // Filled in phase 04 when a service x area landing page is
            // published. Nullable, and no foreign key yet because the
            // landing_pages table belongs to the seo module.
            $table->unsignedBigInteger('landing_page_id')->nullable();

            $table->timestamps();

            $table->unique(['area_id', 'service_id']);
            $table->index(['service_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('area_service');
        Schema::dropIfExists('areas');
    }
};
