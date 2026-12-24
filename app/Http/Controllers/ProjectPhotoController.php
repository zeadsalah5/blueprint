<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Finishing\Projects\Models\ReportPhoto;
use Finishing\Projects\Support\PhotoFiles;
use Finishing\Projects\Support\ProjectAccess;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** The only way to a photo from a site. Anyone without the right gets a 404, as if it were not there. */
class ProjectPhotoController extends Controller
{
    public function __invoke(Request $request, ReportPhoto $photo, int $size): Response
    {
        abort_unless(ProjectAccess::canSeePhoto($request, $photo), 404);

        $bytes = PhotoFiles::read($photo, $size) ?? abort(404);

        // Short, so a photo that is hidden does not stay in the browser for days.
        return response($bytes, 200, ['Content-Type' => 'image/webp', 'Cache-Control' => 'private, max-age=600']);
    }
}
