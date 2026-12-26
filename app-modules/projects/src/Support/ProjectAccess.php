<?php

declare(strict_types=1);

namespace Finishing\Projects\Support;

use Finishing\Core\Enums\PanelFeature;
use Finishing\Identity\Models\Customer;
use Finishing\Identity\Models\User;
use Finishing\Identity\Support\CustomerSession;
use Finishing\Projects\Models\PaymentProof;
use Finishing\Projects\Models\Project;
use Finishing\Projects\Models\ReportPhoto;
use Illuminate\Http\Request;

/** Who may see a project from outside the panel: its customer, and the staff who may open it. */
final class ProjectAccess
{
    public static function customer(): ?Customer
    {
        $customer = auth('customer')->user();

        return $customer instanceof Customer && $customer->is_active && CustomerSession::isCurrent($customer)
            && PanelFeature::ClientPortal->isOpen() ? $customer : null;
    }

    public static function canListen(Request $request, string $projectUlid): bool
    {
        $project = Project::query()->where('ulid', $projectUlid)->first();

        return $project !== null && (self::customer()?->id === $project->customer_id || self::staffMaySee($request, $project));
    }

    public static function canSeePhoto(Request $request, ReportPhoto $photo): bool
    {
        return ($photo->isForCustomer() && self::customer()?->id === $photo->project->customer_id)
            || self::staffMaySee($request, $photo->project);
    }

    public static function canSeeProof(Request $request, PaymentProof $proof): bool
    {
        $user = $request->user('web');

        return (self::customer()?->id === $proof->customer_id && CustomerPayments::areOpen())
            || ($user instanceof User && $user->can('collect', $proof->project));
    }

    private static function staffMaySee(Request $request, Project $project): bool
    {
        $user = $request->user('web');

        return $user instanceof User && $user->can('view', $project);
    }
}
