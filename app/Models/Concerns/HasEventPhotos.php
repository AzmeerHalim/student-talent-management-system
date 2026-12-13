<?php

namespace App\Models\Concerns;

trait HasEventPhotos
{
    /** @return list<string> */
    public function eventPhotos(): array
    {
        return $this->event_photo_paths ?: (filled($this->event_photo_path) ? [$this->event_photo_path] : []);
    }
}
