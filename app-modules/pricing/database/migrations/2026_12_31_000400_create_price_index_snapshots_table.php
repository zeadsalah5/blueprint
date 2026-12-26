<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('price_index_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->date('month');
            // Null for everywhere together. MySQL lets nulls repeat in a unique key, hence `scope`.
            $table->foreignId('area_id')->nullable()->constrained('areas')->cascadeOnUpdate()->cascadeOnDelete();
            $table->unsignedBigInteger('scope')->default(0);
            $table->foreignId('finishing_level_id')->constrained('finishing_levels')->cascadeOnUpdate()->cascadeOnDelete();
            // Both null when there were too few offers. How few, and what they came to, is not kept.
            $table->unsignedBigInteger('per_sqm')->nullable();
            $table->unsignedInteger('offers')->nullable();
            $table->timestamps();
            $table->unique(['month', 'scope', 'finishing_level_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_index_snapshots');
    }
};
