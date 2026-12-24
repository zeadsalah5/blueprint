<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What a visitor was actually told.
 *
 * Names and prices are copied in, not referenced: the customer holds a PDF
 * with these figures, and the panel has to show the same ones after the price
 * list has moved on.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('estimates', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('lead_id')->constrained('leads')->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('lead_reference', 20);
            $table->string('property_type', 30);
            $table->unsignedInteger('size_sqm');
            $table->unsignedSmallInteger('rooms');
            $table->unsignedSmallInteger('bathrooms');
            $table->foreignId('finishing_level_id')->nullable()->constrained('finishing_levels')->cascadeOnUpdate()->nullOnDelete();
            $table->json('level_name');
            $table->unsignedBigInteger('total_min');
            $table->unsignedBigInteger('total_max');
            $table->string('locale', 5);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('estimate_items', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('estimate_id')->constrained('estimates')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('services')->cascadeOnUpdate()->nullOnDelete();
            $table->json('name');
            $table->json('section');
            $table->string('unit', 30);
            $table->unsignedBigInteger('quantity_milli');
            $table->unsignedBigInteger('unit_min');
            $table->unsignedBigInteger('unit_max');
            $table->unsignedBigInteger('total_min');
            $table->unsignedBigInteger('total_max');
            $table->boolean('is_optional')->default(false);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('estimate_items');
        Schema::dropIfExists('estimates');
    }
};
