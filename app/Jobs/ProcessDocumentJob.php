<?php

namespace App\Jobs;

use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Services\PdfExtractorService;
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

    public function handle(
        TextExtractorService $extractor,
        TextChunkerService $chunker,
        PdfExtractorService $pdfExtractor,
    ): void {
        $document = $this->document;

        $document->status = DocumentStatus::Processing;
        $document->save();

        try {
            if ($document->mime_type === 'application/pdf') {
                $rows  = [];
                $index = 0;

                foreach ($pdfExtractor->extract($document->storage_path) as ['page' => $pageNum, 'text' => $text]) {
                    foreach ($chunker->chunk($text) as $content) {
                        $rows[] = [
                            'chunk_index' => $index++,
                            'content'     => $content,
                            'word_count'  => str_word_count($content),
                            'page_number' => $pageNum,
                        ];
                    }
                }
            } else {
                $text   = $extractor->extract($document->storage_path);
                $chunks = $chunker->chunk($text);

                $rows = array_map(
                    fn (string $content, int $i) => [
                        'chunk_index' => $i,
                        'content'     => $content,
                        'word_count'  => str_word_count($content),
                        'page_number' => null,
                    ],
                    $chunks,
                    array_keys($chunks),
                );
            }

            $document->chunks()->createMany($rows);

            $document->status      = DocumentStatus::Completed;
            $document->chunk_count = count($rows);
            $document->save();

            GenerateDocumentEmbeddingsJob::dispatch($document);
        } catch (Throwable $e) {
            $document->status        = DocumentStatus::Failed;
            $document->error_message = $e->getMessage();
            $document->save();

            throw $e;
        }
    }
}
