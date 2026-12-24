<?php

declare(strict_types=1);

namespace Finishing\Projects\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Projects\Enums\MaterialStatus;
use Finishing\Projects\Models\MaterialRequest;
use Finishing\Projects\Support\ProjectLog;
use Illuminate\Support\Facades\DB;

/** Says where a requested material has got to. */
final class MoveMaterialRequest implements Action
{
    public function handle(MaterialRequest $request, MaterialStatus $status): void
    {
        if ($request->status === $status) {
            return;
        }

        DB::transaction(static function () use ($request, $status): void {
            $from = $request->status;
            $request->update(['status' => $status]);
            ProjectLog::record($request->project, 'material.moved', 'تغيير حالة خامة', ['material' => $request->name, 'from' => $from->value, 'to' => $status->value], isPublic: false);
        });
    }
}
