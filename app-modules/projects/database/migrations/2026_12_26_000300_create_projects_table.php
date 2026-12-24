<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The least a signed contract needs behind it. Phases, tasks and media are phase 10. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('reference', 20)->unique();
            // Unique, so one contract can never open two projects.
            $table->foreignId('contract_id')->unique()->constrained('contracts')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('contract_reference', 20);
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('area_id')->nullable()->constrained('areas')->cascadeOnUpdate()->nullOnDelete();
            $table->string('status', 30)->index();
            // Piasters.
            $table->unsignedBigInteger('value');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
