<?php

use App\Contracts\EmbeddingProviderInterface;
use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Models\DocumentChunk;
use App\Models\User;
use App\Services\SemanticSearchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
});

// --- helpers ---

function makeDocForSemantic(User $user, string $title = 'Doc', DocumentStatus $status = DocumentStatus::Completed): Document
{
    return Document::create([
        'user_id'           => $user->id,
        'title'             => $title,
        'original_filename' => "{$title}.txt",
        'storage_path'      => 'documents/test.txt',
        'size'              => 100,
        'status'            => $status,
        'chunk_count'       => 0,
    ]);
}

function addEmbeddedChunk(Document $document, string $content, array $vector, int $index = 0): DocumentChunk
{
    return DocumentChunk::create([
        'document_id' => $document->id,
        'chunk_index' => $index,
        'content'     => $content,
        'word_count'  => str_word_count($content),
        'embedding'   => json_encode($vector),
    ]);
}

function makeService(array $queryVector): SemanticSearchService
{
    $embedder = Mockery::mock(EmbeddingProviderInterface::class);
    $embedder->shouldReceive('embed')->andReturn($queryVector);
    return new SemanticSearchService($embedder);
}

// --- hasEmbeddedChunks ---

test('hasEmbeddedChunks returns false when no embedded chunks exist', function () {
    $user = User::factory()->create();
    $doc  = makeDocForSemantic($user);
    DocumentChunk::create([
        'document_id' => $doc->id,
        'chunk_index' => 0,
        'content'     => 'no embedding',
        'word_count'  => 2,
        'embedding'   => null,
    ]);

    $service = makeService([]);
    expect($service->hasEmbeddedChunks($user))->toBeFalse();
});

test('hasEmbeddedChunks returns true when at least one embedded chunk exists', function () {
    $vector = array_fill(0, 4, 0.5);
    $user   = User::factory()->create();
    $doc    = makeDocForSemantic($user);
    addEmbeddedChunk($doc, 'Has embedding', $vector, 0);

    $service = makeService($vector);
    expect($service->hasEmbeddedChunks($user))->toBeTrue();
});

// --- search ---

test('returns empty array when user has no embedded chunks', function () {
    $user    = User::factory()->create();
    $service = makeService(array_fill(0, 4, 1.0));

    expect($service->search($user, 'anything'))->toBe([]);
});

test('returns chunks ranked by cosine similarity highest first', function () {
    $user = User::factory()->create();
    $doc  = makeDocForSemantic($user);

    // Query vector: [1, 0, 0, 0]
    // Chunk A embedding: [1, 0, 0, 0] → similarity 1.0 (perfect match)
    // Chunk B embedding: [0, 1, 0, 0] → similarity 0.0 (orthogonal, below threshold)
    // Chunk C embedding: [0.8, 0.6, 0, 0] → similarity ~0.8
    $chunkA = addEmbeddedChunk($doc, 'Best match', [1, 0, 0, 0], 0);
    addEmbeddedChunk($doc, 'No match', [0, 1, 0, 0], 1);
    $chunkC = addEmbeddedChunk($doc, 'Good match', [0.8, 0.6, 0, 0], 2);

    $service = makeService([1, 0, 0, 0]);
    $results = $service->search($user, 'query', 5);

    expect($results)->toHaveCount(2)
        ->and($results[0]['chunk_id'])->toBe($chunkA->id)
        ->and($results[0]['score'])->toBeGreaterThan($results[1]['score'])
        ->and($results[1]['chunk_id'])->toBe($chunkC->id);
});

test('filters out results below 0.3 similarity threshold', function () {
    $user = User::factory()->create();
    $doc  = makeDocForSemantic($user);

    // [1, 0, 0, 0] vs [0, 1, 0, 0] → cosine similarity = 0.0 → filtered
    addEmbeddedChunk($doc, 'Low similarity', [0, 1, 0, 0], 0);

    $service = makeService([1, 0, 0, 0]);
    $results = $service->search($user, 'query');

    expect($results)->toHaveCount(0);
});

test('user cannot see another users chunks', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $docB = makeDocForSemantic($userB);
    addEmbeddedChunk($docB, 'User B content', [1, 0, 0, 0], 0);

    $service = makeService([1, 0, 0, 0]);
    $results = $service->search($userA, 'query');

    expect($results)->toHaveCount(0);
});

test('only searches completed documents', function () {
    $user = User::factory()->create();

    $pendingDoc = makeDocForSemantic($user, 'Pending', DocumentStatus::Pending);
    addEmbeddedChunk($pendingDoc, 'Pending content', [1, 0, 0, 0], 0);

    $completedDoc = makeDocForSemantic($user, 'Completed', DocumentStatus::Completed);
    $chunk        = addEmbeddedChunk($completedDoc, 'Completed content', [1, 0, 0, 0], 0);

    $service = makeService([1, 0, 0, 0]);
    $results = $service->search($user, 'query');

    expect($results)->toHaveCount(1)
        ->and($results[0]['chunk_id'])->toBe($chunk->id);
});

test('respects the limit parameter', function () {
    $user = User::factory()->create();
    $doc  = makeDocForSemantic($user);

    for ($i = 0; $i < 5; $i++) {
        addEmbeddedChunk($doc, "Chunk {$i}", [1, 0, 0, 0], $i);
    }

    $service = makeService([1, 0, 0, 0]);
    $results = $service->search($user, 'query', 3);

    expect($results)->toHaveCount(3);
});
