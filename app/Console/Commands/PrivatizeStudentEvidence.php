<?php

namespace App\Console\Commands;

use App\Services\StudentProof;
use Illuminate\Console\Command;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class PrivatizeStudentEvidence extends Command
{
    protected $signature = 'evidence:privatize {--check : Report whether any legacy evidence remains on the public disk}';

    protected $description = 'Move legacy student evidence to private storage without changing its record paths';

    public function handle(): int
    {
        $public = Storage::disk('public');
        $private = Storage::disk('local');
        $paths = [];
        foreach (StudentProof::DIRECTORIES as $directory) {
            array_push($paths, ...$public->allFiles($directory));
        }

        if ($this->option('check')) {
            $this->line(count($paths).' legacy evidence files on the public disk.');

            return $paths === [] ? self::SUCCESS : self::FAILURE;
        }

        foreach ($paths as $path) {
            if (! StudentProof::isEvidencePath($path)) {
                throw new RuntimeException('A legacy evidence file has an unsupported path. Review it before reopening the site.');
            }
            $this->privatize($public, $private, $path);
        }

        $this->info(count($paths).' evidence files moved to private storage and verified.');

        return self::SUCCESS;
    }

    private function privatize(FilesystemAdapter $public, FilesystemAdapter $private, string $path): void
    {
        $hash = hash_file('sha256', $public->path($path));
        if ($hash === false) {
            throw new RuntimeException("Could not verify the source evidence file {$path}.");
        }

        if (! $private->exists($path)) {
            $temporary = $path.'.'.Str::uuid().'.transfer';
            $source = $public->readStream($path);
            if (! is_resource($source)) {
                throw new RuntimeException("Could not read evidence file {$path}.");
            }
            try {
                if (! $private->put($temporary, $source)
                    || hash_file('sha256', $private->path($temporary)) !== $hash
                    || ! $private->move($temporary, $path)) {
                    throw new RuntimeException("Could not copy evidence file {$path} to private storage.");
                }
            } finally {
                fclose($source);
                $private->delete($temporary);
            }
        }

        if (hash_file('sha256', $private->path($path)) !== $hash || ! $public->delete($path)) {
            throw new RuntimeException("Could not retire public evidence file {$path}. The source or an existing private copy requires review.");
        }
    }
}
