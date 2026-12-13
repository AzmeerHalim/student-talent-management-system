<?php

namespace App\Services;

use App\Models\Achievement;
use App\Models\Participation;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class StudentProof
{
    public const DIRECTORIES = ['certificates', 'event_photos'];

    public const PHOTO_LIMIT = 5;

    public const PHOTO_KILOBYTES = 500;

    public const CERTIFICATE_MEGABYTES = 2;

    private array $newPaths = [];

    private array $replacedPaths = [];

    public static function hasPdf(?string $path): bool
    {
        return str_ends_with(strtolower($path ?? ''), '.pdf');
    }

    public static function isEvidencePath(?string $path): bool
    {
        if ($path === null || str_contains($path, '\\') || preg_match('/[\x00-\x1f:\x7f]/', $path)) {
            return false;
        }

        $segments = explode('/', $path);

        return count($segments) > 1
            && in_array($segments[0], self::DIRECTORIES, true)
            && array_intersect($segments, ['', '.', '..']) === [];
    }

    public static function deleteFiles(array $paths): void
    {
        Storage::disk('local')->delete(array_values(array_filter($paths, self::isEvidencePath(...))));
    }

    public static function rules(?string $certificate, bool $hasPhotos): array
    {
        $photoRules = ['file', 'mimes:jpg,jpeg,png', 'max:'.self::PHOTO_KILOBYTES, 'dimensions:min_width=1,min_height=1'];

        return [
            'certificate' => [
                'bail', self::hasPdf($certificate) ? 'nullable' : 'required',
                'file', 'mimes:pdf', 'extensions:pdf', 'max:'.(self::CERTIFICATE_MEGABYTES * 1024),
            ],
            'event_photos' => [
                $hasPhotos ? 'sometimes' : 'required_without:event_photo',
                'array', 'list', 'max:'.self::PHOTO_LIMIT, 'prohibits:event_photo',
            ],
            'event_photos.*' => ['bail', 'required', ...$photoRules],
            // Forms opened before the update may still send a single event_photo.
            'event_photo' => ['bail', 'nullable', ...$photoRules],
        ];
    }

    public static function messages(): array
    {
        return [
            'certificate.required' => __('Upload a PDF certificate.'),
            'certificate.mimes' => __('The certificate must be a PDF.'),
            'certificate.extensions' => __('The certificate must be a PDF.'),
            'certificate.max' => __('The certificate must be :size MB or smaller.', ['size' => self::CERTIFICATE_MEGABYTES]),
            'event_photos.required_without' => __('Upload at least one event photo.'),
            'event_photos.max' => __('Select up to :count event photos.', ['count' => self::PHOTO_LIMIT]),
            'event_photos.*.mimes' => __('Event photos must be JPG or PNG files.'),
            'event_photos.*.dimensions' => __('An event photo could not be read. Select a valid JPG or PNG.'),
            'event_photos.*.max' => __('Each event photo must be :size KB or smaller.', ['size' => self::PHOTO_KILOBYTES]),
        ];
    }

    public static function transaction(Closure $save): mixed
    {
        $proof = new self;

        try {
            return DB::transaction(function () use ($save, $proof) {
                $result = $save($proof);
                if ($proof->replacedPaths !== []) {
                    DB::afterCommit(fn () => rescue(fn () => self::deleteFiles($proof->replacedPaths)));
                }

                return $result;
            });
        } catch (Throwable $exception) {
            if ($proof->newPaths !== []) {
                rescue(fn () => self::deleteFiles($proof->newPaths));
            }

            throw $exception;
        }
    }

    public function replace(Participation|Achievement $submission, array $data): void
    {
        if ($certificate = $data['certificate'] ?? null) {
            $column = $submission instanceof Participation ? 'certificate_path' : 'certificate';
            if (filled($submission->$column)) {
                $this->replacedPaths[] = $submission->$column;
            }
            $submission->$column = $this->store($certificate, 'certificates');
        }

        $photos = ($data['event_photos'] ?? []) ?: (isset($data['event_photo']) ? [$data['event_photo']] : []);
        if ($photos !== []) {
            array_push($this->replacedPaths, ...$submission->eventPhotos());
            $submission->event_photo_paths = array_map(fn (UploadedFile $photo) => $this->store($photo, 'event_photos'), $photos);
            $submission->event_photo_path = null;
        }
    }

    private function store(UploadedFile $file, string $directory): string
    {
        $path = $file->store($directory, 'local');
        throw_if($path === false, RuntimeException::class, 'Could not store student proof.');
        $this->newPaths[] = $path;

        return $path;
    }
}
