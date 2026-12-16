<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The two pieces of per-area editorial content the area page is designed
 * around: the local considerations panel and the area's own FAQ.
 *
 * `intro` already covers the prose. These two are lists, and a list of
 * translated items cannot go through spatie/laravel-translatable without a
 * column per locale, so each one is a single JSON document whose items carry
 * flat per-locale keys — the same shape the service page's Builder blocks use
 * (ADR 28, ADR 36). Being lists is also what keeps their order stable across
 * MySQL and MariaDB (ADR 35).
 *
 * Both nullable: an area with nothing local to say renders neither section.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('areas', function (Blueprint $table): void {
            $table->json('notes')->nullable()->after('intro');
            $table->json('faqs')->nullable()->after('notes');
        });
    }

    public function down(): void
    {
        Schema::table('areas', function (Blueprint $table): void {
            $table->dropColumn(['notes', 'faqs']);
        });
    }
};
