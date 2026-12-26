<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Finishing\Aftercare\Models\MaintenancePhoto;
use Finishing\Aftercare\Support\AftercareAccess;
use Finishing\Aftercare\Support\MaintenanceFiles;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** The only way to a photo of a repair. Anyone without the right gets a 404, as if it were not there. */
class MaintenancePhotoController extends Controller
{
    public function __invoke(Request $request, MaintenancePhoto $photo, int $size, AftercareAccess $access, MaintenanceFiles $files): Response
    {
        abort_unless($access->canSeePhoto($request, $photo), 404);

        return response($files->read($photo, $size) ?? abort(404), 200, ['Content-Type' => 'image/webp', 'Cache-Control' => 'private, max-age=600']);
    }
}
