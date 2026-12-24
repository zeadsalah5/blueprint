<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Prices, and what each kind of unit is priced from.
 *
 * `price_rules` is append-only: a new price is a new row with its own
 * `effective_from`, so the history needs no second table and cannot disagree
 * with the current price.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('price_rules', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('service_id')->constrained('services')->cascadeOnUpdate()->restrictOnDelete();

            // Null means the price is the same at every finishing level.
            $table->foreignId('finishing_level_id')->nullable()
                ->constrained('finishing_levels')->cascadeOnUpdate()->restrictOnDelete();

            $table->string('unit', 30);

            // Piasters. Both null means "no longer priced from this date",
            // which is how a price is withdrawn without deleting its history.
            $table->unsignedBigInteger('min_price')->nullable();
            $table->unsignedBigInteger('max_price')->nullable();

            $table->date('effective_from');
            $table->string('note', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->timestamps();

            $table->index(['service_id', 'finishing_level_id', 'unit', 'effective_from'], 'price_rules_lookup');
        });

        Schema::create('estimate_templates', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('property_type', 30)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('estimate_template_items', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('estimate_template_id')->constrained('estimate_templates')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('service_id')->constrained('services')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('unit', 30);

            // quantity = fixed + per_sqm x area + per_room x rooms + per_bathroom x bathrooms
            $table->decimal('qty_fixed', 10, 3)->default(0);
            $table->decimal('qty_per_sqm', 10, 3)->default(0);
            $table->decimal('qty_per_room', 10, 3)->default(0);
            $table->decimal('qty_per_bathroom', 10, 3)->default(0);

            // Offered as an extra on step four instead of always counted.
            $table->boolean('is_optional')->default(false);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();

            $table->unique(['estimate_template_id', 'service_id', 'unit'], 'template_item_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('estimate_template_items');
        Schema::dropIfExists('estimate_templates');
        Schema::dropIfExists('price_rules');
    }
};
