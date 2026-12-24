<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** No ULID: a row is a doorbell, read by its place in the queue and gone in two days. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('realtime_events', function (Blueprint $table): void {
            $table->id();
            $table->string('channel', 100);
            $table->string('event', 60);
            $table->json('payload');
            $table->timestamp('created_at')->index();

            $table->index(['channel', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('realtime_events');
    }
};
