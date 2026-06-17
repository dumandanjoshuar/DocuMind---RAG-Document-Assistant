<?php

use App\Contracts\AiProviderInterface;
use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Models\DocumentChunk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
});

// --- helpers ---

function makeCompletedDocumentForAsk(User $user, string $title = 'Test Doc'): Document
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

function addChunkForAsk(Document $document, string $content, int $index = 0): DocumentChunk
{
    return DocumentChunk::create([
        'document_id' => $document->id,
        'chunk_index' => $index,
        'content'     => $content,
        'word_count'  => str_word_count($content),
    ]);
}

function fakeOllamaOk(string $content = 'Faked answer.'): void
{
    Http::fake([
        '*/api/chat' => Http::response([
            'message' => ['role' => 'assistant', 'content' => $content],
        ], 200),
    ]);
}

// --- GET /ask ---

test('guest is redirected to login on GET ask', function () {
    $this->get(route('ask'))
        ->assertRedirect(route('login'));
});

test('authenticated user sees empty ask page', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('ask'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Ask')
            ->where('question', '')
            ->where('answer', null)
            ->where('sources', [])
            ->where('error', null)
        );
});

// --- POST /ask validation ---

test('guest is redirected to login on POST ask', function () {
    $this->post(route('ask.answer'), ['question' => 'Test question?'])
        ->assertRedirect(route('login'));
});

test('question is required', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('ask.answer'), [])
        ->assertSessionHasErrors('question');
});

test('question under 3 characters is rejected', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('ask.answer'), ['question' => 'hi'])
        ->assertSessionHasErrors('question');
});

test('question over 255 characters is rejected', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('ask.answer'), ['question' => str_repeat('a', 256)])
        ->assertSessionHasErrors('question');
});

// --- POST /ask answer ---

test('valid question with matching chunks returns an answer', function () {
    fakeOllamaOk('The fox is quick.');

    $user = User::factory()->create();
    $doc  = makeCompletedDocumentForAsk($user);
    addChunkForAsk($doc, 'The quick brown fox jumps over the lazy dog.', 0);

    $this->actingAs($user)
        ->post(route('ask.answer'), ['question' => 'What does the fox do?'])
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Ask')
            ->where('question', 'What does the fox do?')
            ->where('answer', 'The fox is quick.')
            ->where('error', null)
        );
});

test('sources are included when an answer is returned', function () {
    fakeOllamaOk('Some answer.');

    $user  = User::factory()->create();
    $doc   = makeCompletedDocumentForAsk($user, 'My Report');
    $chunk = addChunkForAsk($doc, 'Report covers quarterly results.', 0);

    $this->actingAs($user)
        ->post(route('ask.answer'), ['question' => 'What does the report cover?'])
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('sources', 1)
            ->where('sources.0.chunk_id', $chunk->id)
            ->where('sources.0.document_title', 'My Report')
        );
});

test('no matching chunks returns cannot-find message without calling ollama', function () {
    $mock = $this->mock(AiProviderInterface::class);
    $mock->shouldNotReceive('chat');

    $user = User::factory()->create();
    makeCompletedDocumentForAsk($user);
    // no chunks added — search returns empty

    $this->actingAs($user)
        ->post(route('ask.answer'), ['question' => 'Tell me about unicorns'])
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('answer', 'I could not find an answer in your uploaded documents.')
            ->where('sources', [])
        );
});

test('ollama failure returns error prop with null answer', function () {
    Http::fake([
        '*/api/chat' => Http::response('Internal Server Error', 500),
    ]);

    $user = User::factory()->create();
    $doc  = makeCompletedDocumentForAsk($user);
    addChunkForAsk($doc, 'The quick brown fox jumps over the lazy dog.', 0);

    $this->actingAs($user)
        ->post(route('ask.answer'), ['question' => 'What does the fox do?'])
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('answer', null)
            ->where('error', 'Could not reach the AI provider. Please try again later.')
        );
});

test('ask uses semantic search when embedded chunks exist', function () {
    Http::fake([
        '*/api/embeddings' => Http::response(['embedding' => array_fill(0, 4, 1.0)], 200),
        '*/api/chat'       => Http::response(['message' => ['role' => 'assistant', 'content' => 'Semantic answer.']], 200),
    ]);

    $user  = User::factory()->create();
    $doc   = makeCompletedDocumentForAsk($user);
    $chunk = addChunkForAsk($doc, 'The quick brown fox.', 0);

    // Matching embedding: high similarity to the query vector [1,1,1,1]
    $chunk->embedding = json_encode([1.0, 1.0, 1.0, 1.0]);
    $chunk->save();

    $this->actingAs($user)
        ->post(route('ask.answer'), ['question' => 'What does the fox do?'])
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Ask')
            ->where('error', null)
            ->has('sources', 1)
            ->where('sources.0.chunk_id', $chunk->id)
        );
});

test('ask falls back to keyword search when no embedded chunks exist', function () {
    fakeOllamaOk('Keyword answer.');

    $user  = User::factory()->create();
    $doc   = makeCompletedDocumentForAsk($user);
    $chunk = addChunkForAsk($doc, 'The quick brown fox jumps over the lazy dog.', 0);
    // No embedding on chunk — keyword search should be used

    $this->actingAs($user)
        ->post(route('ask.answer'), ['question' => 'What does the fox do?'])
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('error', null)
            ->has('sources', 1)
            ->where('sources.0.chunk_id', $chunk->id)
        );
});

test('ask falls back to keyword search when semantic search throws RuntimeException', function () {
    // Embedding endpoint fails, chat succeeds
    Http::fake([
        '*/api/embeddings' => Http::response('Connection refused', 500),
        '*/api/chat'       => Http::response(['message' => ['role' => 'assistant', 'content' => 'Fallback answer.']], 200),
    ]);

    $user  = User::factory()->create();
    $doc   = makeCompletedDocumentForAsk($user);
    $chunk = addChunkForAsk($doc, 'The quick brown fox jumps over the lazy dog.', 0);

    // Give the chunk an embedding so hasEmbeddedChunks() returns true
    $chunk->embedding = json_encode([1.0, 0.0]);
    $chunk->save();

    $this->actingAs($user)
        ->post(route('ask.answer'), ['question' => 'What does the fox do?'])
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('error', null)
            ->has('sources', 1)
        );
});

test('user cannot see another users chunks as sources', function () {
    fakeOllamaOk('Some answer.');

    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $docB = makeCompletedDocumentForAsk($userB, 'Secret Doc');
    addChunkForAsk($docB, 'Secret data about unicorns here.', 0);

    $this->actingAs($userA)
        ->post(route('ask.answer'), ['question' => 'What about unicorns?'])
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('sources', [])
            ->where('answer', 'I could not find an answer in your uploaded documents.')
        );
});
