<?php

namespace App\Jobs;

use App\Contracts\EmbeddingProviderInterface;
use App\Models\Document;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class GenerateDocumentEmbeddingsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public readonly Document $document) {}

    public function handle(EmbeddingProviderInterface $embedder): void
    {
        $chunks = $this->document->chunks()->orderBy('chunk_index')->get();

        foreach ($chunks as $chunk) {
            if ($chunk->embedding !== null) {
                continue;
            }

            $vector = $embedder->embed($chunk->content);

            $chunk->embedding = json_encode($vector);
            $chunk->save();
        }
    }
}
