<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Money is in piasters throughout. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_milestones', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnUpdate()->restrictOnDelete();
            // The contract's own row for it. Unique, so copying twice copies once.
            $table->ulid('contract_payment')->unique();
            $table->string('name', 160);
            $table->unsignedBigInteger('amount');
            // Basis points inside the amount. Null where the contract does not say.
            $table->unsignedInteger('tax_rate')->nullable();
            $table->boolean('is_extra')->default(false);
            $table->string('trigger', 20);
            $table->foreignId('project_phase_id')->nullable()->constrained('project_phases')->cascadeOnUpdate()->nullOnDelete();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('payment_requests', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('reference', 20)->unique();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('payment_milestone_id')->constrained('payment_milestones')->cascadeOnUpdate()->restrictOnDelete();
            // The milestone again while the request stands, null once cancelled: one standing request each.
            $table->unsignedBigInteger('standing_for')->nullable()->unique();
            $table->date('issued_on');
            $table->date('due_on')->index();
            $table->char('currency', 3)->default('EGP');
            $table->unsignedBigInteger('subtotal');
            $table->unsignedInteger('tax_rate')->nullable();
            $table->unsignedBigInteger('tax');
            $table->unsignedBigInteger('total');
            // Both parties as they were that day.
            $table->json('seller');
            $table->json('buyer');
            $table->foreignId('issued_by')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->dateTime('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->string('cancel_reason', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('payment_request_lines', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('payment_request_id')->constrained('payment_requests')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('description', 255);
            $table->unsignedInteger('quantity_milli')->default(1000);
            $table->unsignedBigInteger('unit_price');
            $table->unsignedBigInteger('subtotal');
            $table->unsignedBigInteger('tax');
            $table->unsignedBigInteger('total');
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('payment_proofs', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('payment_request_id')->constrained('payment_requests')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('status', 20)->index();
            $table->string('note', 500)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->dateTime('reviewed_at')->nullable();
            $table->string('rejection_reason', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('reference', 20)->unique();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('payment_request_id')->constrained('payment_requests')->cascadeOnUpdate()->restrictOnDelete();
            // Made by the form that recorded it, or the proof it came from: sent twice, recorded once.
            $table->string('entry_key', 36)->unique();
            $table->foreignId('payment_proof_id')->nullable()->unique()->constrained('payment_proofs')->cascadeOnUpdate()->restrictOnDelete();
            $table->unsignedBigInteger('amount');
            $table->string('method', 20);
            $table->date('paid_on');
            $table->string('bank_reference', 100)->nullable();
            $table->string('note', 500)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->dateTime('reversed_at')->nullable();
            $table->foreignId('reversed_by')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->string('reversal_reason', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('payment_reminders', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('payment_request_id')->constrained('payment_requests')->cascadeOnUpdate()->cascadeOnDelete();
            // Days after the due date.
            $table->unsignedSmallInteger('step');
            $table->timestamps();
            $table->unique(['payment_request_id', 'step']);
        });
    }

    public function down(): void
    {
        foreach (['payment_reminders', 'payments', 'payment_proofs', 'payment_request_lines', 'payment_requests', 'payment_milestones'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
