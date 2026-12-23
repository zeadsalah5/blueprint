<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Which sales agents cover which areas.
 *
 * This table *is* the configuration for round-robin assignment: an area with
 * no row here has no agent, and a lead from it stays unassigned rather than
 * going to whoever happens to be first in the users table. The panel surfaces
 * unassigned leads instead of hiding them, because "nobody covers New Capital"
 * is something the sales manager needs to see, not something the system should
 * paper over by guessing.
 *
 * It lives in `crm` rather than in `identity` or `catalog` because who sells
 * where is a CRM decision; neither of those modules has an opinion about it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('area_sales_agent', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('area_id')
                ->constrained('areas')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->timestamps();

            // One row per pair: covering an area twice would double an
            // agent's odds in the rotation, silently.
            $table->unique(['area_id', 'user_id']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('area_sales_agent');
    }
};
