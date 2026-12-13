<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class ActivityPosterController extends Controller
{
    public function __invoke(Request $request, Activity $activity): Response
    {
        abort_unless($request->user()->isStudent() || $request->user()->isItcAdmin(), 403);
        abort_unless($activity->poster_path, 404);

        $image = Storage::disk('local')->get($activity->poster_path);
        abort_if($image === null, 404);

        return response($image, 200, [
            'Content-Type' => match (pathinfo($activity->poster_path, PATHINFO_EXTENSION)) {
                'jpg', 'jpeg' => 'image/jpeg',
                'png' => 'image/png',
                'webp' => 'image/webp',
            },
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
