<?php

declare(strict_types=1);

namespace App\Http\Controllers\Field;

use App\Http\Controllers\Controller;
use App\Http\Requests\FieldSubmissionRequest;
use Finishing\Aftercare\Field\AssignedVisits;
use Finishing\Identity\Models\User;
use Finishing\Projects\Actions\ReceiveFieldSubmission;
use Finishing\Projects\Contracts\FieldProjects;
use Finishing\Projects\Exceptions\SubmissionRefused;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Vite;

/** The site supervisor's app: its page, what makes it installable, and its data. */
class FieldAppController extends Controller
{
    /** The phone keeps a copy of this page, so nothing about a person may be in it. */
    public function app(): View
    {
        return view('field.app');
    }

    public function data(Request $request, FieldProjects $projects, AssignedVisits $visits): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()
            ->json([
                'user' => ['id' => $user->ulid, 'name' => $user->name],
                'projects' => $projects->forUser($user->id),
                'visits' => $visits->forUser($user->id),
            ])
            ->header('Cache-Control', 'no-store');
    }

    public function sync(FieldSubmissionRequest $request, ReceiveFieldSubmission $receive): JsonResponse
    {
        try {
            $new = $receive->handle($request->submission());
        } catch (SubmissionRefused $refused) {
            return response()->json(['message' => $refused->getMessage()], 409);
        }

        return response()->json(['recorded' => $new]);
    }

    public function worker(): Response
    {
        $assets = array_map(Vite::asset(...), ['resources/css/app.css', 'resources/css/field.css', 'resources/js/field.js']);
        array_push($assets, ...self::imported('resources/js/field.js'));

        // Asked for here because the browser only fetches a font once it has drawn
        // with it, and by then the connection may be gone.
        foreach (['ibm-plex-sans-arabic-400-arabic', 'ibm-plex-sans-arabic-500-arabic', 'ibm-plex-sans-arabic-600-arabic', 'ibm-plex-sans-arabic-700-arabic', 'manrope-var-latin'] as $font) {
            $assets[] = '/fonts/'.$font.'.woff2';
        }

        return response()
            ->view('field.worker', ['assets' => $assets, 'version' => substr(hash('sha256', implode('', $assets)), 0, 12)])
            ->header('Content-Type', 'text/javascript; charset=utf-8')
            ->header('Cache-Control', 'no-cache');
    }

    /**
     * Files the script itself loads. Missing one of them, the app does not open without a connection.
     *
     * @return list<string>
     */
    private static function imported(string $entry): array
    {
        $files = File::exists(public_path('build/manifest.json')) ? File::json(public_path('build/manifest.json')) : [];
        $found = [];
        $queue = $files[$entry]['imports'] ?? [];

        while (($name = array_shift($queue)) !== null) {
            $path = '/build/'.$files[$name]['file'];

            if (! in_array($path, $found, true)) {
                $found[] = $path;
                array_push($queue, ...($files[$name]['imports'] ?? []));
            }
        }

        return $found;
    }

    public function manifest(): JsonResponse
    {
        return response()->json([
            'id' => '/field/app',
            'name' => __('field.name'),
            'short_name' => __('field.app'),
            'start_url' => route('filament.field.app', absolute: false),
            'scope' => '/field/',
            'display' => 'standalone',
            'dir' => 'rtl',
            'lang' => 'ar-EG',
            'background_color' => '#F5F3EE',
            'theme_color' => '#354A40',
            'icons' => [
                ['src' => '/icons/field-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/icons/field-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/icons/field-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ], options: JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)->header('Content-Type', 'application/manifest+json');
    }
}
