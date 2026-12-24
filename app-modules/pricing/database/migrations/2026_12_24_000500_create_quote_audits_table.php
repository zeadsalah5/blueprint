<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per calculation in the cost auditor. No name and no phone: the
 * visitor gives neither, and sales match a WhatsApp message by `audit_code`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quote_audits', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('audit_code', 20)->unique();

            $table->unsignedInteger('area');
            $table->string('unit_state', 20);
            $table->string('tier', 20);
            $table->unsignedTinyInteger('bathrooms');
            $table->unsignedTinyInteger('rooms');
            $table->unsignedTinyInteger('ac_units');
            $table->boolean('has_elevator');
            $table->boolean('needs_aluminum');
            $table->string('location', 40)->nullable();

            // Piasters, like every amount in the database.
            $table->unsignedBigInteger('competitor_quote')->nullable();
            $table->string('risk_level', 20)->nullable();
            $table->unsignedBigInteger('direct_cost');
            $table->unsignedBigInteger('cost_plus_total');
            $table->unsignedBigInteger('package_total');
            $table->unsignedBigInteger('hidden_total');

            // The figures as shown, so the PDF still matches after a rate changes.
            $table->json('breakdown_json');

            $table->string('lead_tier', 20)->index();
            $table->boolean('whatsapp_clicked')->default(false)->index();
            $table->string('utm_source', 500)->nullable();
            $table->string('utm_medium', 500)->nullable();
            $table->string('utm_campaign', 500)->nullable();
            $table->string('locale', 5);
            $table->timestamps();
            $table->softDeletes();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quote_audits');
    }
};
