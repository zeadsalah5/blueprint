<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contracts', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('reference', 20)->unique();
            $table->foreignId('quotation_id')->constrained('quotations')->cascadeOnUpdate()->restrictOnDelete();
            // One contract per accepted version, whatever happens at the same moment.
            $table->foreignId('quotation_version_id')->unique()->constrained('quotation_versions')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('quotation_response_id')->constrained('quotation_responses')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('status', 30)->index();
            $table->string('customer_name');
            $table->string('customer_phone', 20);
            $table->string('customer_email');
            $table->longText('body');
            $table->unsignedBigInteger('total');
            // SHA-256 of everything the customer is shown.
            $table->char('fingerprint', 64);
            $table->dateTime('expires_at');
            $table->dateTime('signed_at')->nullable();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->cascadeOnUpdate()->restrictOnDelete();
            // Another customer already has this email, so it was left off the new one.
            $table->boolean('email_taken')->default(false);
            $table->string('pdf_path')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('contract_milestones', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('contract_id')->constrained('contracts')->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('name', 160);
            // Basis points.
            $table->unsignedInteger('percent');
            $table->unsignedBigInteger('amount');
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('contract_signatures', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('contract_id')->unique()->constrained('contracts')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('name');
            $table->string('image_path');
            $table->char('fingerprint', 64);
            $table->string('email');
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('signature_codes', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('contract_id')->constrained('contracts')->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('code_hash');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->dateTime('expires_at');
            $table->dateTime('used_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['signature_codes', 'contract_signatures', 'contract_milestones', 'contracts'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
