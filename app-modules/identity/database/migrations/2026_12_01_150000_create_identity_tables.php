<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Staff and customers are separate tables on separate guards (CLAUDE.md).
 *
 * Only portable schema builder calls here, no raw SQL: the same migration has
 * to run on MariaDB locally and MySQL 8 in CI and production (ADR 25).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Laravel's own migration created `users`; add what the platform needs.
        Schema::table('users', function (Blueprint $table): void {
            $table->ulid('ulid')->nullable()->after('id')->unique();
            $table->string('phone')->nullable()->after('email');
            $table->boolean('is_active')->default(true)->after('password');
            $table->softDeletes();
        });

        Schema::create('customers', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();

            $table->string('name');
            // Egyptian mobile, validated as 01[0125]xxxxxxxx at the form layer.
            $table->string('phone')->unique();
            $table->string('whatsapp')->nullable();
            $table->string('email')->nullable()->unique();

            $table->timestamp('email_verified_at')->nullable();
            $table->timestamp('phone_verified_at')->nullable();

            // Null until the customer sets one: accounts are created from a won
            // lead, and sign-in is by phone OTP from phase 10.
            $table->string('password')->nullable();
            $table->rememberToken();

            $table->boolean('is_active')->default(true);

            $table->timestamps();
            $table->softDeletes();

            $table->index('is_active');
        });

        // Separate broker so a staff reset token can never unlock a customer.
        Schema::create('customer_password_reset_tokens', function (Blueprint $table): void {
            $table->string('phone')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_password_reset_tokens');
        Schema::dropIfExists('customers');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['ulid']);
            $table->dropColumn(['ulid', 'phone', 'is_active', 'deleted_at']);
        });
    }
};
