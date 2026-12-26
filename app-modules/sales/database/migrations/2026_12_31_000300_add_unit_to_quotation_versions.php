<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** What the offer covers. The price index divides by it, so it is sealed with the version. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quotation_versions', function (Blueprint $table): void {
            $table->unsignedInteger('size_sqm')->nullable();
            $table->foreignId('finishing_level_id')->nullable()->constrained('finishing_levels')->cascadeOnUpdate()->nullOnDelete();
            // False for part of a job, painting only for one: its price per metre means something else.
            $table->boolean('is_whole_unit')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('quotation_versions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('finishing_level_id');
            $table->dropColumn(['size_sqm', 'is_whole_unit']);
        });
    }
};
