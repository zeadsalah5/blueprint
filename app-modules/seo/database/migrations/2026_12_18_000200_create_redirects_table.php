<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Redirects, and the 404s that have no redirect yet.
 *
 * Two tables because they are two different things: a redirect is a decision
 * the company has made, and a 404 hit is evidence that it needs to make one.
 * The admin turns the second into the first.
 *
 * `from_path` is stored without the leading slash, query string or host, so
 * the middleware can look it up with one indexed equality check on every
 * request that would otherwise 404 — and never on a request that would not.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('redirects', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();

            $table->string('from_path')->unique();
            $table->string('to_path');

            // 301 by default. A slug change is permanent; 302 exists for the
            // rare deliberate temporary move.
            $table->unsignedSmallInteger('status')->default(301);

            // Whether the platform wrote it (a slug changed) or a person did.
            $table->string('source')->default('manual');

            $table->boolean('is_active')->default(true);

            $table->unsignedInteger('hits')->default(0);
            $table->timestamp('last_hit_at')->nullable();

            $table->timestamps();

            $table->index(['is_active', 'from_path']);
        });

        Schema::create('not_found_hits', function (Blueprint $table): void {
            $table->id();

            $table->string('path')->unique();
            $table->unsignedInteger('hits')->default(1);
            $table->string('last_referrer')->nullable();
            $table->timestamp('last_hit_at')->nullable();

            $table->timestamps();

            $table->index('hits');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('not_found_hits');
        Schema::dropIfExists('redirects');
    }
};
