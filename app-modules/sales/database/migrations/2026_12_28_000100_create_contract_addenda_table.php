<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contract_addenda', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('contract_id')->constrained('contracts')->cascadeOnUpdate()->restrictOnDelete();
            // The change order's number. Unique, so approving twice adds the money once.
            $table->string('reference', 20)->unique();
            $table->string('title', 160);
            $table->text('description');
            $table->unsignedBigInteger('amount');
            $table->dateTime('approved_at');
            $table->foreignId('approved_by')->constrained('customers')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });

        Schema::table('contract_milestones', function (Blueprint $table): void {
            // Null for what was signed. The signature's fingerprint covers only those.
            $table->foreignId('addendum_id')->nullable()->after('contract_id')->constrained('contract_addenda')->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('contract_milestones', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('addendum_id');
        });

        Schema::dropIfExists('contract_addenda');
    }
};
