<?php

use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Models\DocumentChunk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
});

test('user can view their own document', function () {
    $user = User::factory()->create();
    $document = Document::create([
        'user_id' => $user->id,
        'title' => 'My Doc',
        'original_filename' => 'my-doc.txt',
        'storage_path' => 'documents/my-doc.txt',
        'size' => 500,
        'status' => DocumentStatus::Completed,
        'chunk_count' => 2,
    ]);

    $this->actingAs($user)
        ->get(route('documents.show', $document))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('documents/Show')
            ->where('document.id', $document->id)
            ->where('document.title', 'My Doc')
        );
});

test('user cannot view another users document', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();

    $document = Document::create([
        'user_id' => $owner->id,
        'title' => 'Private',
        'original_filename' => 'private.txt',
        'storage_path' => 'documents/private.txt',
        'size' => 100,
        'status' => DocumentStatus::Completed,
    ]);

    $this->actingAs($other)
        ->get(route('documents.show', $document))
        ->assertForbidden();
});

test('guests cannot view a document', function () {
    $user = User::factory()->create();
    $document = Document::create([
        'user_id' => $user->id,
        'title' => 'Doc',
        'original_filename' => 'doc.txt',
        'storage_path' => 'documents/doc.txt',
        'size' => 100,
        'status' => DocumentStatus::Completed,
    ]);

    $this->get(route('documents.show', $document))
        ->assertRedirect(route('login'));
});

test('show page returns paginated chunks', function () {
    $user = User::factory()->create();
    $document = Document::create([
        'user_id' => $user->id,
        'title' => 'Chunked',
        'original_filename' => 'chunked.txt',
        'storage_path' => 'documents/chunked.txt',
        'size' => 300,
        'status' => DocumentStatus::Completed,
        'chunk_count' => 3,
    ]);

    foreach (range(0, 2) as $i) {
        DocumentChunk::create([
            'document_id' => $document->id,
            'chunk_index' => $i,
            'content' => "Chunk content {$i}.",
            'word_count' => 3,
        ]);
    }

    $this->actingAs($user)
        ->get(route('documents.show', $document))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('documents/Show')
            ->has('chunks.data', 3)
        );
});
