<?php

namespace App\Http\Controllers;

use App\Enums\DocumentStatus;
use App\Http\Requests\StoreDocumentRequest;
use App\Jobs\GenerateDocumentEmbeddingsJob;
use App\Jobs\ProcessDocumentJob;
use App\Models\Document;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class DocumentController extends Controller
{
    public function index(Request $request): Response
    {
        $documents = $request->user()
            ->documents()
            ->latest()
            ->paginate(15)
            ->through(fn (Document $doc) => [
                'id' => $doc->id,
                'title' => $doc->title,
                'original_filename' => $doc->original_filename,
                'status' => $doc->status->value,
                'chunk_count' => $doc->chunk_count,
                'size' => $doc->size,
                'created_at' => $doc->created_at->toISOString(),
                'error_message' => $doc->error_message,
            ]);

        return Inertia::render('documents/Index', [
            'documents' => $documents,
        ]);
    }

    public function store(StoreDocumentRequest $request): RedirectResponse
    {
        $file = $request->file('file');

        $storagePath = $file->store('documents', 'local');

        $document = $request->user()->documents()->create([
            'title' => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            'original_filename' => $file->getClientOriginalName(),
            'storage_path' => $storagePath,
            'mime_type' => $file->getMimeType() ?? 'text/plain',
            'size' => $file->getSize(),
            'status' => DocumentStatus::Pending,
        ]);

        ProcessDocumentJob::dispatch($document);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Document uploaded and queued for processing.']);

        return to_route('documents.index');
    }

    public function destroy(Request $request, Document $document): RedirectResponse
    {
        abort_if($document->user_id !== $request->user()->id, 403);

        Storage::disk('local')->delete($document->storage_path);
        $document->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Document deleted.']);

        return to_route('documents.index');
    }

    public function show(Request $request, Document $document): Response
    {
        abort_if($document->user_id !== $request->user()->id, 403);

        $chunks = $document->chunks()
            ->paginate(50)
            ->through(fn ($chunk) => [
                'id'          => $chunk->id,
                'chunk_index' => $chunk->chunk_index,
                'content'     => $chunk->content,
                'word_count'  => $chunk->word_count,
                'page_number' => $chunk->page_number,
            ]);

        return Inertia::render('documents/Show', [
            'document' => [
                'id'                => $document->id,
                'title'             => $document->title,
                'original_filename' => $document->original_filename,
                'status'            => $document->status->value,
                'chunk_count'       => $document->chunk_count,
                'embedded_count'    => $document->chunks()->whereNotNull('embedding')->count(),
                'size'              => $document->size,
                'created_at'        => $document->created_at->toISOString(),
                'error_message'     => $document->error_message,
            ],
            'chunks' => $chunks,
        ]);
    }

    public function generateEmbeddings(Request $request, Document $document): RedirectResponse
    {
        abort_if($document->user_id !== $request->user()->id, 403);

        GenerateDocumentEmbeddingsJob::dispatch($document);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Embedding generation queued.']);

        return to_route('documents.show', $document);
    }
}
