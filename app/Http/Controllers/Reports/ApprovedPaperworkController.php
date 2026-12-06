<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ApprovedPaperworkController extends Controller
{
    public function __invoke(Request $request, Activity $activity): StreamedResponse
    {
        $user = $request->user();
        $lecturerId = $user->isLecturer() ? $user->accompanyingLecturer?->id : null;

        abort_unless($user->isItcAdmin() || $user->isCoordinator() || ($lecturerId && (
            $lecturerId == $activity->accompanying_id
            || $activity->participations()->where('accompanying_id', $lecturerId)->exists()
        )), 403);

        $disk = Storage::disk('local');
        abort_unless($activity->paperwork_path && $disk->exists($activity->paperwork_path), 404);

        return $disk->response($activity->paperwork_path, 'approved-paperwork.pdf', [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
