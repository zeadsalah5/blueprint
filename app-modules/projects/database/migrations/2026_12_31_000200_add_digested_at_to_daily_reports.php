<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('daily_reports', function (Blueprint $table): void {
            // When the customer was told of it.
            $table->dateTime('digested_at')->nullable();
            $table->index(['digested_at', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('daily_reports', function (Blueprint $table): void {
            $table->dropIndex(['digested_at', 'created_at']);
            $table->dropColumn('digested_at');
        });
    }
};
