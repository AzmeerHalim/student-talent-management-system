<?php

namespace App\Http\Controllers;

use App\Models\Achievement;
use App\Models\Participation;
use App\Services\StudentProof;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentEvidenceController extends Controller
{
    public function participation(Request $request, Participation $participation, string $file): StreamedResponse
    {
        return $this->show($request, $participation, $file, $participation->certificate_path);
    }

    public function achievement(Request $request, Achievement $achievement, string $file): StreamedResponse
    {
        return $this->show($request, $achievement, $file, $achievement->certificate);
    }

    private function show(Request $request, Achievement|Participation $record, string $file, ?string $certificate): StreamedResponse
    {
        $user = $request->user();
        $lecturer = $user->isLecturer() ? $user->accompanyingLecturer : null;
        $assigned = $lecturer?->is_active && (int) $record->accompanying_id === $lecturer->id
            && ($record instanceof Participation || ($record->isSelfSubmitted() && $record->requires_lecturer_review));
        $owner = $user->isStudent() && $user->studentProfile?->id === (int) $record->student_id;
        abort_unless($owner || $assigned || $user->isCoordinator(), 403);

        $path = $file === 'certificate' ? $certificate : ($record->eventPhotos()[(int) $file - 1] ?? null);
        abort_unless(StudentProof::isEvidencePath($path), 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);
        $type = $disk->mimeType($path);
        abort_unless(in_array($type, ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'], true), 404);

        return $disk->response($path, basename($path), [
            'Content-Type' => $type,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Cross-Origin-Resource-Policy' => 'same-origin',
        ]);
    }
}
