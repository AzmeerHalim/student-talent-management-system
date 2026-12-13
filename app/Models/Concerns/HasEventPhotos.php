<?php

namespace App\Models\Concerns;

use App\Models\Participation;

trait HasEventPhotos
{
    /** @return list<string> */
    public function eventPhotos(): array
    {
        return $this->event_photo_paths ?: (filled($this->event_photo_path) ? [$this->event_photo_path] : []);
    }

    public function evidenceUrl(string|int $file): string
    {
        return $this instanceof Participation
            ? route('evidence.participations', [$this, $file], absolute: false)
            : route('evidence.achievements', [$this, $file], absolute: false);
    }
}
