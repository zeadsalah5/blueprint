<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Money is in piasters. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenance_requests', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('reference', 20)->unique();
            // Made by the form, so a request sent twice is opened once.
            $table->string('entry_key', 36)->unique();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('warranty_item_id')->nullable()->constrained('warranty_items')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('project_reference', 40);
            $table->string('category', 160);
            $table->text('description');
            $table->string('urgency', 20);
            $table->string('status', 20)->index();
            $table->string('coverage', 20);
            $table->string('coverage_basis', 20);
            $table->string('coverage_reason', 500)->nullable();
            $table->unsignedBigInteger('price')->nullable();
            $table->dateTime('priced_at')->nullable();
            $table->foreignId('priced_by')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->dateTime('answered_at')->nullable();
            $table->string('answer_ip', 45)->nullable();
            $table->string('answer_user_agent', 500)->nullable();
            $table->string('decline_reason', 500)->nullable();
            $table->dateTime('solved_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->string('cancel_reason', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('maintenance_visits', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('maintenance_request_id')->constrained('maintenance_requests')->cascadeOnUpdate()->restrictOnDelete();
            // The request again until the visit is over, then null: one visit at a time.
            $table->unsignedBigInteger('standing_for')->nullable()->unique();
            $table->foreignId('supervisor_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('status', 20)->index();
            $table->dateTime('starts_at')->index();
            $table->dateTime('ends_at');
            $table->string('instructions', 500)->nullable();
            // The phone's id for the report that closed it. Its photos name this.
            $table->uuid('client_id')->nullable()->unique();
            $table->text('note')->nullable();
            $table->boolean('is_solved')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('maintenance_photos', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('maintenance_request_id')->constrained('maintenance_requests')->cascadeOnUpdate()->restrictOnDelete();
            // Null for the customer's own pictures of the problem.
            $table->foreignId('maintenance_visit_id')->nullable()->constrained('maintenance_visits')->cascadeOnUpdate()->restrictOnDelete();
            $table->uuid('client_id')->nullable()->unique();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['maintenance_photos', 'maintenance_visits', 'maintenance_requests'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
