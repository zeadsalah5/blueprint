<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Support;

use Finishing\Aftercare\Enums\AftercareFeature;
use Finishing\Aftercare\Models\MaintenancePhoto;
use Finishing\Aftercare\Models\MaintenanceVisit;
use Finishing\Core\Enums\PanelFeature;
use Finishing\Identity\Models\User;
use Finishing\Projects\Contracts\ProjectDirectory;
use Finishing\Projects\Support\ProjectAccess;
use Illuminate\Http\Request;

final class AftercareAccess
{
    public function __construct(private readonly ProjectDirectory $projects) {}

    /** Customers read all of it in the portal, so a closed portal closes this too. */
    public static function isOpen(): bool
    {
        return AftercareFeature::Aftercare->isOn() && PanelFeature::ClientPortal->isOpen();
    }

    public function canSeePhoto(Request $request, MaintenancePhoto $photo): bool
    {
        if (self::isOpen() && ProjectAccess::customer()?->id === $photo->request->customer_id) {
            return true;
        }

        $user = $request->user('web');

        return $user instanceof User && $user->is_active
            && ($this->projects->isSeenBy($photo->request->project_id, $user) || self::visits($user, $photo));
    }

    private static function visits(User $user, MaintenancePhoto $photo): bool
    {
        return MaintenanceVisit::query()->where('maintenance_request_id', $photo->maintenance_request_id)->where('supervisor_id', $user->id)->exists();
    }
}
