<?php

use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Models\DocumentChunk;
use App\Models\User;
use App\Services\KeywordSearchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
});

// --- helpers ---

function makeCompletedDocument(User $user, string $title = 'Test Doc'): Document
{
    return Document::create([
        'user_id' => $user->id,
        'title' => $title,
        'original_filename' => "{$title}.txt",
        'storage_path' => 'documents/test.txt',
        'size' => 100,
        'status' => DocumentStatus::Completed,
        'chunk_count' => 0,
    ]);
}

function addChunk(Document $document, string $content, int $index = 0): DocumentChunk
{
    return DocumentChunk::create([
        'document_id' => $document->id,
        'chunk_index' => $index,
        'content' => $content,
        'word_count' => str_word_count($content),
    ]);
}

// --- HTTP tests ---

test('guest is redirected to login', function () {
    $this->get(route('search'))
        ->assertRedirect(route('login'));
});

test('authenticated user can visit search page with empty state', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('search'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Search')
            ->where('query', '')
            ->where('results', [])
        );
});

test('empty query returns no results', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('search', ['q' => '']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('query', '')
            ->where('results', [])
        );
});

test('query over 255 characters is rejected with validation error', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('search', ['q' => str_repeat('a', 256)]))
        ->assertSessionHasErrors('q');
});

test('search returns only matching chunks', function () {
    $user = User::factory()->create();
    $doc  = makeCompletedDocument($user);
    $matching = addChunk($doc, 'The quick brown fox jumps over the lazy dog.', 0);
    addChunk($doc, 'Completely unrelated content about bananas.', 1);

    $this->actingAs($user)
        ->get(route('search', ['q' => 'fox']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Search')
            ->has('results', 1)
            ->where('results.0.chunk_id', $matching->id)
        );
});

test('search returns nothing for non-completed documents', function () {
    $user = User::factory()->create();
    $doc  = Document::create([
        'user_id'           => $user->id,
        'title'             => 'Pending',
        'original_filename' => 'pending.txt',
        'storage_path'      => 'documents/pending.txt',
        'size'              => 100,
        'status'            => DocumentStatus::Pending,
    ]);
    addChunk($doc, 'The quick brown fox.', 0);

    $this->actingAs($user)
        ->get(route('search', ['q' => 'fox']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('results', []));
});

test('user cannot see another users chunks', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $docB = makeCompletedDocument($userB, 'UserB Doc');
    addChunk($docB, 'Secret data about unicorns.', 0);

    $this->actingAs($userA)
        ->get(route('search', ['q' => 'unicorns']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('results', []));
});

test('results are sorted by score with highest first', function () {
    $user = User::factory()->create();
    $doc  = makeCompletedDocument($user);

    // High density: "apple" three times in a short chunk
    $highChunk = addChunk($doc, 'Apple apple apple.', 0);
    // Low density: "apple" once in a longer chunk
    addChunk($doc, 'An apple a day keeps the doctor away from the hospital ward.', 1);

    $this->actingAs($user)
        ->get(route('search', ['q' => 'apple']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('results', 2)
            ->where('results.0.chunk_id', $highChunk->id)
        );
});

test('search results include document title and filename', function () {
    $user = User::factory()->create();
    $doc  = makeCompletedDocument($user, 'My Report');
    addChunk($doc, 'This report covers quarterly results.', 0);

    $this->actingAs($user)
        ->get(route('search', ['q' => 'report']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('results.0.document_title', 'My Report')
            ->where('results.0.document_filename', 'My Report.txt')
        );
});

// --- KeywordSearchService integration tests (need DB) ---

test('service search returns empty for blank query', function () {
    $user    = User::factory()->create();
    $service = new KeywordSearchService;
    expect($service->search($user, ''))->toBe([]);
    expect($service->search($user, '   '))->toBe([]);
});

test('service search returns empty when user has no completed documents', function () {
    $user = User::factory()->create();
    Document::create([
        'user_id'           => $user->id,
        'title'             => 'Pending',
        'original_filename' => 'pending.txt',
        'storage_path'      => 'documents/p.txt',
        'size'              => 100,
        'status'            => DocumentStatus::Pending,
    ]);
    $service = new KeywordSearchService;
    expect($service->search($user, 'anything'))->toBe([]);
});

test('service search respects user scoping', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $docB = Document::create([
        'user_id'           => $userB->id,
        'title'             => 'B Doc',
        'original_filename' => 'b.txt',
        'storage_path'      => 'documents/b.txt',
        'size'              => 100,
        'status'            => DocumentStatus::Completed,
    ]);
    DocumentChunk::create([
        'document_id' => $docB->id,
        'chunk_index' => 0,
        'content'     => 'Secret unicorn data.',
        'word_count'  => 3,
    ]);

    $service = new KeywordSearchService;
    expect($service->search($userA, 'unicorn'))->toBe([]);
});

test('service search caps results at the limit', function () {
    $user = User::factory()->create();
    $doc  = Document::create([
        'user_id'           => $user->id,
        'title'             => 'Doc',
        'original_filename' => 'doc.txt',
        'storage_path'      => 'documents/doc.txt',
        'size'              => 100,
        'status'            => DocumentStatus::Completed,
    ]);

    foreach (range(0, 4) as $i) {
        DocumentChunk::create([
            'document_id' => $doc->id,
            'chunk_index' => $i,
            'content'     => 'keyword keyword keyword repeated here.',
            'word_count'  => 6,
        ]);
    }

    $service = new KeywordSearchService;
    expect($service->search($user, 'keyword', 3))->toHaveCount(3);
});
