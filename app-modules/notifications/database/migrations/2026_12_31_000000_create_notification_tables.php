<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Only what an editor changed. The original words live in lang/.
        Schema::create('notification_templates', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('kind', 40);
            $table->string('locale', 5);
            $table->string('subject', 200);
            $table->text('body');
            $table->text('note')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->timestamps();
            $table->unique(['kind', 'locale']);
        });

        Schema::create('notification_logs', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('kind', 40)->index();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->cascadeOnUpdate()->nullOnDelete();
            $table->string('email');
            $table->string('locale', 5);
            $table->string('subject', 250);
            // Encrypted: it holds private links.
            $table->text('payload');
            $table->string('status', 20)->index();
            $table->string('error', 300)->nullable();
            $table->dateTime('sent_at')->nullable();
            $table->timestamps();
            $table->index('created_at');
        });

        Schema::create('customer_notifications', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('kind', 40);
            $table->string('title', 250);
            $table->string('url', 500)->nullable();
            $table->dateTime('read_at')->nullable();
            $table->timestamps();
            $table->index(['customer_id', 'read_at']);
            $table->index('created_at');
        });

        // No row means yes.
        Schema::create('notification_preferences', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('topic', 40);
            $table->boolean('by_email');
            $table->timestamps();
            $table->unique(['customer_id', 'topic']);
        });
    }

    public function down(): void
    {
        foreach (['notification_preferences', 'customer_notifications', 'notification_logs', 'notification_templates'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
