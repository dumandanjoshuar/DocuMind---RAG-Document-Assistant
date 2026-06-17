<?php

namespace App\Jobs;

use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Services\TextChunkerService;
use App\Services\TextExtractorService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class ProcessDocumentJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public readonly Document $document) {}

    public function handle(TextExtractorService $extractor, TextChunkerService $chunker): void
    {
        $document = $this->document;

        $document->status = DocumentStatus::Processing;
        $document->save();

        try {
            $text = $extractor->extract($document->storage_path);
            $chunks = $chunker->chunk($text);

            $rows = array_map(
                fn (string $content, int $index) => [
                    'chunk_index' => $index,
                    'content' => $content,
                    'word_count' => str_word_count($content),
                ],
                $chunks,
                array_keys($chunks),
            );

            $document->chunks()->createMany($rows);

            $document->status = DocumentStatus::Completed;
            $document->chunk_count = count($chunks);
            $document->save();
        } catch (Throwable $e) {
            $document->status = DocumentStatus::Failed;
            $document->error_message = $e->getMessage();
            $document->save();

            throw $e;
        }
    }
}
