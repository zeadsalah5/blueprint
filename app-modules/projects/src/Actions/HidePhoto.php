<?php

declare(strict_types=1);

namespace Finishing\Projects\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Projects\Models\ReportPhoto;
use Finishing\Projects\Support\ProjectLog;
use Illuminate\Support\Facades\DB;

/** Takes a photo away from the customer, or gives it back. */
final class HidePhoto implements Action
{
    public function handle(ReportPhoto $photo, bool $hidden): void
    {
        DB::transaction(static function () use ($photo, $hidden): void {
            $photo->update(['hidden_at' => $hidden ? now() : null]);
            ProjectLog::record($photo->project, $hidden ? 'photo.hidden' : 'photo.shown', $hidden ? 'إخفاء صورة عن العميل' : 'إظهار صورة للعميل', ['photo' => $photo->ulid]);
        });
    }
}
