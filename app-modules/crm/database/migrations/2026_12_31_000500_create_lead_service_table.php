<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Every service a lead asked for. `leads.service_id` stays: it is the first one
 * they chose, which is what conversions are counted by.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lead_service', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lead_id')->constrained('leads')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('service_id')->constrained('services')->cascadeOnUpdate()->cascadeOnDelete();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->unique(['lead_id', 'service_id']);
        });

        $ids = [];

        foreach (DB::table('services')->get(['id', 'name']) as $service) {
            foreach ((array) json_decode((string) $service->name, true) as $name) {
                $ids[(string) $name] = (int) $service->id;
            }
        }

        DB::table('leads')->whereNotNull('service_id')->orderBy('id')->each(static function (object $lead) use ($ids): void {
            $chosen = [(int) $lead->service_id];

            // Until now the others were a line in the details.
            if (preg_match('/^(?:خدمات أخرى مطلوبة|Also asked for): (.+)$/mu', (string) $lead->details, $line) === 1) {
                foreach (explode('، ', $line[1]) as $name) {
                    $chosen[] = $ids[trim($name)] ?? null;
                }
            }

            foreach (array_values(array_unique(array_filter($chosen))) as $sort => $id) {
                DB::table('lead_service')->insert(['lead_id' => $lead->id, 'service_id' => $id, 'sort' => $sort]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_service');
    }
};
