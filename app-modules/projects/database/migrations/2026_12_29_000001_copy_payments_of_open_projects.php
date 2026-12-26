<?php

declare(strict_types=1);

use Finishing\Projects\Actions\SyncPaymentMilestones;
use Finishing\Projects\Models\Project;
use Illuminate\Database\Migrations\Migration;

/** Projects opened before payments were kept have theirs only in the contract. */
return new class extends Migration
{
    public function up(): void
    {
        $sync = app(SyncPaymentMilestones::class);

        Project::query()->each(static fn (Project $project) => $sync->handle($project));
    }

    public function down(): void {}
};
