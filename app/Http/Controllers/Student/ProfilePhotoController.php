<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\StudentProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class ProfilePhotoController extends Controller
{
    public function show(Request $request, string $filename): Response
    {
        return $this->photoResponse($request->user()->studentProfile?->profile_photo_path, $filename);
    }

    public function showForLeaderboard(StudentProfile $student, string $filename): Response
    {
        return $this->photoResponse($student->profile_photo_path, $filename);
    }

    private function photoResponse(?string $path, string $filename): Response
    {
        abort_unless($path && basename($path) === $filename, 404);

        $image = Storage::disk('local')->get($path);
        abort_if($image === null, 404);

        return response($image, 200, [
            'Content-Type' => match (pathinfo($path, PATHINFO_EXTENSION)) {
                'jpg', 'jpeg' => 'image/jpeg',
                'png' => 'image/png',
                'webp' => 'image/webp',
            },
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $profile = $request->user()->studentProfile();
        abort_unless($profile->exists(), 404);

        $data = $request->validate([
            'profile_photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], attributes: ['profile_photo' => __('profile picture')]);

        $disk = Storage::disk('local');
        $path = $data['profile_photo']->store('student-profile-photos', 'local');

        if ($path === false) {
            throw ValidationException::withMessages([
                'profile_photo' => __('The picture could not be saved. Please try again.'),
            ]);
        }

        try {
            $previousPath = DB::transaction(function () use ($profile, $path) {
                $student = $profile->lockForUpdate()->firstOrFail();
                $previousPath = $student->profile_photo_path;
                $student->profile_photo_path = $path;
                $student->save();

                return $previousPath;
            });
        } catch (Throwable $exception) {
            $disk->delete($path);

            throw $exception;
        }

        if ($previousPath) {
            $disk->delete($previousPath);
        }

        return redirect()->route('profile')->with('success', 'Profile picture updated.');
    }
}
