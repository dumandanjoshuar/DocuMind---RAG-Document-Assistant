<?php

use App\Enums\DocumentStatus;
use App\Jobs\ProcessDocumentJob;
use App\Models\Document;
use App\Models\DocumentChunk;
use App\Models\User;
use App\Services\PdfExtractorService;
use App\Services\TextChunkerService;
use App\Services\TextExtractorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
});

function makeDocument(string $content = "First paragraph.\n\nSecond paragraph."): Document
{
    $user = User::factory()->create();
    $path = 'documents/test.txt';
    Storage::disk('local')->put($path, $content);

    return Document::create([
        'user_id' => $user->id,
        'title' => 'test',
        'original_filename' => 'test.txt',
        'storage_path' => $path,
        'size' => strlen($content),
        'status' => DocumentStatus::Pending,
    ]);
}

test('job sets status to processing then completed', function () {
    $document = makeDocument("Hello world.\n\nSecond paragraph here.");

    ProcessDocumentJob::dispatchSync($document);

    $document->refresh();
    expect($document->status)->toBe(DocumentStatus::Completed)
        ->and($document->chunk_count)->toBeGreaterThan(0);
});

test('job creates correct number of chunks', function () {
    $document = makeDocument("Paragraph one.\n\nParagraph two.\n\nParagraph three.");

    ProcessDocumentJob::dispatchSync($document);

    $document->refresh();
    expect(DocumentChunk::where('document_id', $document->id)->count())->toBe($document->chunk_count);
});

test('chunks have sequential indexes starting at zero', function () {
    $document = makeDocument("A.\n\nB.\n\nC.");

    ProcessDocumentJob::dispatchSync($document);

    $indexes = DocumentChunk::where('document_id', $document->id)
        ->orderBy('chunk_index')
        ->pluck('chunk_index')
        ->toArray();

    expect($indexes)->toBe(range(0, count($indexes) - 1));
});

test('job sets status to failed when file is missing', function () {
    $user = User::factory()->create();

    $document = Document::create([
        'user_id' => $user->id,
        'title' => 'missing',
        'original_filename' => 'missing.txt',
        'storage_path' => 'documents/does-not-exist.txt',
        'size' => 0,
        'status' => DocumentStatus::Pending,
    ]);

    expect(fn () => ProcessDocumentJob::dispatchSync($document))->toThrow(RuntimeException::class);

    $document->refresh();
    expect($document->status)->toBe(DocumentStatus::Failed)
        ->and($document->error_message)->not->toBeNull();
});

test('chunker splits text on double newlines', function () {
    $chunker = new TextChunkerService;
    $text = "First block.\n\nSecond block.\n\nThird block.";

    $chunks = $chunker->chunk($text);

    expect($chunks)->toHaveCount(3);
});

test('chunker handles empty and whitespace-only paragraphs', function () {
    $chunker = new TextChunkerService;
    $text = "  \n\nActual content.\n\n   \n\nMore content.";

    $chunks = $chunker->chunk($text);

    expect($chunks)->toHaveCount(2);
});

test('text extractor reads file from local disk', function () {
    Storage::disk('local')->put('documents/hello.txt', 'Hello from extractor.');

    $extractor = new TextExtractorService;
    $result = $extractor->extract('documents/hello.txt');

    expect($result)->toBe('Hello from extractor.');
});

test('text extractor throws on missing file', function () {
    $extractor = new TextExtractorService;

    expect(fn () => $extractor->extract('documents/nonexistent.txt'))
        ->toThrow(RuntimeException::class);
});

// --- PDF processing ---

function makePdfDocument(): Document
{
    $user = User::factory()->create();
    $path = 'documents/test.pdf';
    Storage::disk('local')->put($path, '%PDF-1.4 fake content');

    return Document::create([
        'user_id'           => $user->id,
        'title'             => 'test',
        'original_filename' => 'test.pdf',
        'storage_path'      => $path,
        'mime_type'         => 'application/pdf',
        'size'              => 100,
        'status'            => DocumentStatus::Pending,
    ]);
}

test('pdf job creates chunks with page numbers', function () {
    $this->mock(PdfExtractorService::class, fn ($m) => $m
        ->shouldReceive('extract')
        ->once()
        ->andReturn([
            ['page' => 1, 'text' => 'Page one discusses foxes and rabbits.'],
            ['page' => 2, 'text' => 'Page two covers cats and dogs in detail.'],
        ])
    );

    $document = makePdfDocument();
    ProcessDocumentJob::dispatchSync($document);
    $document->refresh();

    expect($document->status)->toBe(DocumentStatus::Completed)
        ->and($document->chunk_count)->toBe(2);

    $chunks = DocumentChunk::where('document_id', $document->id)->orderBy('chunk_index')->get();

    expect($chunks[0]->page_number)->toBe(1)
        ->and($chunks[1]->page_number)->toBe(2);
});

test('scanned pdf with no readable text results in failed status', function () {
    $this->mock(PdfExtractorService::class, fn ($m) => $m
        ->shouldReceive('extract')
        ->once()
        ->andThrow(new RuntimeException('No readable text found. Scanned PDFs are not supported yet.'))
    );

    $document = makePdfDocument();

    expect(fn () => ProcessDocumentJob::dispatchSync($document))->toThrow(RuntimeException::class);

    $document->refresh();

    expect($document->status)->toBe(DocumentStatus::Failed)
        ->and($document->error_message)->toBe('No readable text found. Scanned PDFs are not supported yet.');
});

test('txt chunks have null page number', function () {
    $document = makeDocument("Paragraph one.\n\nParagraph two.");
    ProcessDocumentJob::dispatchSync($document);

    $chunks = DocumentChunk::where('document_id', $document->id)->get();

    foreach ($chunks as $chunk) {
        expect($chunk->page_number)->toBeNull();
    }
});
