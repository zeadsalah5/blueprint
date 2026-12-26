<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** What was sent, so nothing is sent twice. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenance_reminders', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnUpdate()->cascadeOnDelete();
            // The check's own key in the settings: renaming a check does not send it again.
            $table->string('check_key', 26);
            $table->unsignedSmallInteger('cycle');
            $table->timestamps();
            $table->unique(['project_id', 'check_key', 'cycle']);
        });

        Schema::create('reminder_opt_outs', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('customer_id')->unique()->constrained('customers')->cascadeOnUpdate()->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('review_requests', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('project_id')->unique()->constrained('projects')->cascadeOnUpdate()->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['review_requests', 'reminder_opt_outs', 'maintenance_reminders'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
