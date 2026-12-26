<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warranty_templates', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('name', 120);
            $table->string('property_type', 30)->nullable()->index();
            $table->json('items');
            $table->text('terms')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('warranties', function (Blueprint $table): void {
            $table->id();
            // Printed on the certificate inside the QR code: it never changes.
            $table->ulid('ulid')->unique();
            $table->string('reference', 20)->nullable()->unique();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnUpdate()->restrictOnDelete();
            // The project again until this is cancelled, then null: one warranty each.
            $table->unsignedBigInteger('standing_for')->nullable()->unique();
            $table->string('project_reference', 40);
            $table->string('status', 20)->index();
            $table->date('starts_on')->nullable();
            $table->text('terms')->nullable();
            // Both parties as they were that day.
            $table->json('company')->nullable();
            $table->json('holder')->nullable();
            $table->dateTime('issued_at')->nullable();
            $table->foreignId('issued_by')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->dateTime('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->string('cancel_reason', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('warranty_items', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('warranty_id')->constrained('warranties')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('name', 160);
            $table->unsignedSmallInteger('months');
            // The last day covered. Known once the certificate is issued.
            $table->date('ends_on')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['warranty_items', 'warranties', 'warranty_templates'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
