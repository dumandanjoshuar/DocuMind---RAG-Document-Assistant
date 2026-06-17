<?php

use App\Contracts\EmbeddingProviderInterface;
use App\Enums\DocumentStatus;
use App\Jobs\GenerateDocumentEmbeddingsJob;
use App\Models\Document;
use App\Models\DocumentChunk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
});

// --- helpers ---

function makeDocForEmbeddingTest(User $user, string $title = 'Test'): Document
{
    return Document::create([
        'user_id'           => $user->id,
        'title'             => $title,
        'original_filename' => "{$title}.txt",
        'storage_path'      => 'documents/test.txt',
        'size'              => 100,
        'status'            => DocumentStatus::Completed,
        'chunk_count'       => 0,
    ]);
}

function addChunkForEmbeddingTest(Document $document, string $content, int $index = 0, ?string $embedding = null): DocumentChunk
{
    return DocumentChunk::create([
        'document_id' => $document->id,
        'chunk_index' => $index,
        'content'     => $content,
        'word_count'  => str_word_count($content),
        'embedding'   => $embedding,
    ]);
}

// --- GenerateDocumentEmbeddingsJob ---

test('job stores embedding JSON on each chunk', function () {
    $vector = array_fill(0, 768, 0.1);

    $embedder = $this->mock(EmbeddingProviderInterface::class);
    $embedder->shouldReceive('embed')->twice()->andReturn($vector);

    $user = User::factory()->create();
    $doc  = makeDocForEmbeddingTest($user);
    $c1   = addChunkForEmbeddingTest($doc, 'First chunk.', 0);
    $c2   = addChunkForEmbeddingTest($doc, 'Second chunk.', 1);

    (new GenerateDocumentEmbeddingsJob($doc))->handle($embedder);

    expect($c1->fresh()->embedding)->toBe(json_encode($vector))
        ->and($c2->fresh()->embedding)->toBe(json_encode($vector));
});

test('job skips already-embedded chunks', function () {
    $vector = array_fill(0, 768, 0.2);

    $embedder = $this->mock(EmbeddingProviderInterface::class);
    $embedder->shouldReceive('embed')->once()->andReturn($vector);

    $user = User::factory()->create();
    $doc  = makeDocForEmbeddingTest($user);
    addChunkForEmbeddingTest($doc, 'Already embedded.', 0, json_encode(array_fill(0, 768, 0.5)));
    $new = addChunkForEmbeddingTest($doc, 'Needs embedding.', 1);

    (new GenerateDocumentEmbeddingsJob($doc))->handle($embedder);

    expect($new->fresh()->embedding)->toBe(json_encode($vector));
});

test('job re-throws RuntimeException and leaves chunks without embedding', function () {
    $embedder = $this->mock(EmbeddingProviderInterface::class);
    $embedder->shouldReceive('embed')->once()->andThrow(new \RuntimeException('Ollama down'));

    $user  = User::factory()->create();
    $doc   = makeDocForEmbeddingTest($user);
    $chunk = addChunkForEmbeddingTest($doc, 'Some content.', 0);

    expect(fn () => (new GenerateDocumentEmbeddingsJob($doc))->handle($embedder))
        ->toThrow(\RuntimeException::class, 'Ollama down');

    expect($chunk->fresh()->embedding)->toBeNull();
});

// --- DocumentController::generateEmbeddings ---

test('guest cannot trigger embedding generation', function () {
    $user = User::factory()->create();
    $doc  = makeDocForEmbeddingTest($user);

    $this->post(route('documents.embeddings', $doc))
        ->assertRedirect(route('login'));
});

test('owner can trigger embedding generation and is redirected', function () {
    Queue::fake();

    $user = User::factory()->create();
    $doc  = makeDocForEmbeddingTest($user);
    addChunkForEmbeddingTest($doc, 'Some content.', 0);

    $this->actingAs($user)
        ->post(route('documents.embeddings', $doc))
        ->assertRedirect(route('documents.show', $doc));

    Queue::assertPushed(GenerateDocumentEmbeddingsJob::class, fn ($job) => $job->document->id === $doc->id);
});

test('user cannot trigger embedding generation for another users document', function () {
    Queue::fake();

    $userA = User::factory()->create();
    $userB = User::factory()->create();
    $doc   = makeDocForEmbeddingTest($userB);

    $this->actingAs($userA)
        ->post(route('documents.embeddings', $doc))
        ->assertForbidden();

    Queue::assertNothingPushed();
});
