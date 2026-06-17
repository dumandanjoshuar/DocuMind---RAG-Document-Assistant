<?php

namespace App\Console\Commands;

use App\Jobs\GenerateDocumentEmbeddingsJob;
use App\Models\Document;
use Illuminate\Console\Command;

class GenerateEmbeddingsCommand extends Command
{
    protected $signature = 'embeddings:generate {--document= : Only generate embeddings for this document ID}';

    protected $description = 'Dispatch embedding generation jobs for documents with un-embedded chunks';

    public function handle(): int
    {
        $documentId = $this->option('document');

        $query = Document::query()->whereHas('chunks', fn ($q) => $q->whereNull('embedding'));

        if ($documentId !== null) {
            $query->where('id', $documentId);
        }

        $documents = $query->get();

        if ($documents->isEmpty()) {
            $this->info('No documents with un-embedded chunks found.');
            return Command::SUCCESS;
        }

        foreach ($documents as $document) {
            GenerateDocumentEmbeddingsJob::dispatch($document);
            $this->line("Queued: [{$document->id}] {$document->title}");
        }

        $this->info("Dispatched embedding jobs for {$documents->count()} document(s).");

        return Command::SUCCESS;
    }
}
