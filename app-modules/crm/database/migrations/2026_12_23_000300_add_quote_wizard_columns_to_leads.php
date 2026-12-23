<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Two things the quote wizard asks that the first migration had nowhere to put.
 *
 * `property_type_note` is the free text behind the board's "أخرى" tile, and it
 * exists for exactly the reason `area_note` does: the enum is a closed set
 * because the public projects filter runs on it, and forcing a visitor's
 * "رووف شالية" into one of five cases would either lose it or lie about it.
 * The enum column stays null in that case and this one carries their words.
 *
 * `preferred_contact` is the board's last question — call or WhatsApp. Worth a
 * column rather than a line in `details`, because it changes what the agent
 * does first, and nobody reads a details field before picking up the phone.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table): void {
            $table->string('property_type_note')->nullable()->after('property_type');
            $table->string('preferred_contact')->nullable()->after('whatsapp');
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table): void {
            $table->dropColumn(['property_type_note', 'preferred_contact']);
        });
    }
};
