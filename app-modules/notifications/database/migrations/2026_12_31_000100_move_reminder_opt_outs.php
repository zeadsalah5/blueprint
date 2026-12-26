<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/** Whoever stopped the maintenance reminders stays stopped. One table answers for every topic now. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('reminder_opt_outs')->orderBy('id')->get() as $row) {
            DB::table('notification_preferences')->insert([
                'ulid' => (string) Str::ulid(), 'customer_id' => $row->customer_id, 'topic' => 'checks', 'by_email' => false,
                'created_at' => $row->created_at, 'updated_at' => $row->updated_at,
            ]);
        }

        Schema::drop('reminder_opt_outs');
    }

    public function down(): void
    {
        Schema::create('reminder_opt_outs', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('customer_id')->unique()->constrained('customers')->cascadeOnUpdate()->cascadeOnDelete();
            $table->timestamps();
        });

        foreach (DB::table('notification_preferences')->where('topic', 'checks')->where('by_email', false)->orderBy('id')->get() as $row) {
            DB::table('reminder_opt_outs')->insert(['ulid' => (string) Str::ulid(), 'customer_id' => $row->customer_id, 'created_at' => $row->created_at, 'updated_at' => $row->updated_at]);
        }
    }
};
