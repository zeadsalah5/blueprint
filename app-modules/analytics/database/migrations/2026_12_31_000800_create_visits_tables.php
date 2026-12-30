<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** No ulid: nothing outside the panel ever points at one of these rows, and they are deleted after 90 days. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visits', function (Blueprint $table): void {
            $table->id();
            $table->string('ip', 45)->nullable();
            $table->string('path');
            $table->string('source', 20);
            $table->string('source_name', 100)->nullable();
            $table->boolean('is_bot');
            $table->string('agent', 60)->nullable();
            $table->string('device', 10)->nullable();
            $table->string('referrer_host', 190)->nullable();
            $table->timestamps();

            $table->index(['created_at', 'source', 'is_bot']);
        });

        Schema::create('contact_clicks', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 10);
            $table->string('ip', 45)->nullable();
            $table->string('path');
            $table->string('source', 20);
            $table->timestamps();

            $table->index(['created_at', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_clicks');
        Schema::dropIfExists('visits');
    }
};
