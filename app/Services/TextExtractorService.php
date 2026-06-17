<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use RuntimeException;

class TextExtractorService
{
    public function extract(string $storagePath): string
    {
        $contents = Storage::disk('local')->get($storagePath);

        if ($contents === null) {
            throw new RuntimeException("Could not read file at path: {$storagePath}");
        }

        return $contents;
    }
}
