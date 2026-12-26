<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Finishing\Projects\Models\PaymentProof;
use Finishing\Projects\Support\ProjectAccess;
use Finishing\Projects\Support\ProofFiles;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** The only way to a picture of a transfer. Anyone without the right gets a 404, as if it were not there. */
class PaymentProofController extends Controller
{
    public function __invoke(Request $request, PaymentProof $proof, ProofFiles $files): Response
    {
        abort_unless(ProjectAccess::canSeeProof($request, $proof), 404);

        return response($files->read($proof) ?? abort(404), 200, ['Content-Type' => 'image/webp', 'Cache-Control' => 'private, no-store']);
    }
}
