<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Smalot\PdfParser\Parser;

class PdfExtractorService
{
    /**
     * @return array<int, array{page: int, text: string}>
     */
    public function extract(string $storagePath): array
    {
        if (! Storage::disk('local')->exists($storagePath)) {
            throw new RuntimeException("Could not read file at path: {$storagePath}");
        }

        $absolutePath = Storage::disk('local')->path($storagePath);

        try {
            $pdf   = (new Parser())->parseFile($absolutePath);
            $pages = $pdf->getPages();
        } catch (\Exception $e) {
            throw new RuntimeException("Could not parse PDF: {$e->getMessage()}", 0, $e);
        }

        $result    = [];
        $hasText   = false;

        foreach ($pages as $i => $page) {
            $text = $page->getText();

            if (trim($text) !== '') {
                $hasText    = true;
                $result[]   = ['page' => $i + 1, 'text' => $text];
            }
        }

        if (! $hasText) {
            throw new RuntimeException('No readable text found. Scanned PDFs are not supported yet.');
        }

        return $result;
    }
}
