<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Quotations, their versions, and what the customer answered.
 *
 * Names and prices are copied into the version. What the customer was sent
 * must read the same next year, whatever happens to the catalogue.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quotations', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('reference', 20)->unique();
            $table->foreignId('lead_id')->constrained('leads')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('lead_reference', 20);
            $table->string('status', 30)->index();
            $table->string('customer_name');
            $table->string('customer_phone', 20);
            // Needed before sending, not before drafting.
            $table->string('customer_email')->nullable();
            $table->string('locale', 5);
            $table->foreignId('created_by')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('quotation_versions', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('quotation_id')->constrained('quotations')->cascadeOnUpdate()->cascadeOnDelete();
            $table->unsignedSmallInteger('number');
            $table->text('note')->nullable();
            // Basis points.
            $table->unsignedInteger('tax_rate')->default(0);
            // Piasters, with the default material on every item.
            $table->unsignedBigInteger('subtotal')->default(0);
            $table->unsignedBigInteger('tax')->default(0);
            $table->unsignedBigInteger('total')->default(0);
            $table->dateTime('sent_at')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->timestamps();
            $table->unique(['quotation_id', 'number']);
        });

        Schema::create('quotation_sections', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('quotation_version_id')->constrained('quotation_versions')->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('name', 160);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('quotation_items', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('quotation_section_id')->constrained('quotation_sections')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('services')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('finishing_level_id')->nullable()->constrained('finishing_levels')->cascadeOnUpdate()->nullOnDelete();
            $table->string('name', 200);
            $table->string('level_name', 120)->nullable();
            $table->string('unit', 30);
            // Thousandths of the unit.
            $table->unsignedBigInteger('quantity_milli');
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        // Every item has at least one. The first is what the customer sees
        // chosen; the rest are what they may switch to.
        Schema::create('quotation_options', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('quotation_item_id')->constrained('quotation_items')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('material_id')->nullable()->constrained('materials')->cascadeOnUpdate()->nullOnDelete();
            $table->string('name', 200);
            $table->unsignedBigInteger('unit_price');
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('quotation_views', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('quotation_version_id')->constrained('quotation_versions')->cascadeOnUpdate()->cascadeOnDelete();
            $table->unsignedInteger('seconds')->default(0);
            $table->timestamps();
        });

        // Beside the version and not on it, so a sent version is never written to.
        Schema::create('quotation_responses', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('quotation_version_id')->constrained('quotation_versions')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('kind', 30);
            $table->text('message')->nullable();
            // A list of {item, option} ULIDs.
            $table->json('choices');
            $table->unsignedBigInteger('subtotal');
            $table->unsignedBigInteger('tax');
            $table->unsignedBigInteger('total');
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['responses', 'views', 'options', 'items', 'sections', 'versions'] as $table) {
            Schema::dropIfExists('quotation_'.$table);
        }

        Schema::dropIfExists('quotations');
    }
};
