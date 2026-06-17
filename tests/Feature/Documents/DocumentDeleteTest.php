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

function makeDocumentForDelete(User $user): Document
{
    $path = 'documents/sample.txt';
    Storage::disk('local')->put($path, 'Hello world.');

    $doc = Document::create([
        'user_id'           => $user->id,
        'title'             => 'Sample',
        'original_filename' => 'sample.txt',
        'storage_path'      => $path,
        'size'              => 12,
        'status'            => DocumentStatus::Completed,
        'chunk_count'       => 1,
    ]);

    DocumentChunk::create([
        'document_id' => $doc->id,
        'chunk_index' => 0,
        'content'     => 'Hello world.',
        'word_count'  => 2,
    ]);

    return $doc;
}

test('guest cannot delete a document', function () {
    $user = User::factory()->create();
    $doc  = makeDocumentForDelete($user);

    $this->delete(route('documents.destroy', $doc))
        ->assertRedirect(route('login'));
});

test('owner can delete their own document', function () {
    $user = User::factory()->create();
    $doc  = makeDocumentForDelete($user);

    $this->actingAs($user)
        ->delete(route('documents.destroy', $doc))
        ->assertRedirect(route('documents.index'));

    expect(Document::find($doc->id))->toBeNull();
});

test('deleting a document removes the file from storage', function () {
    $user = User::factory()->create();
    $doc  = makeDocumentForDelete($user);

    Storage::disk('local')->assertExists($doc->storage_path);

    $this->actingAs($user)->delete(route('documents.destroy', $doc));

    Storage::disk('local')->assertMissing($doc->storage_path);
});

test('deleting a document removes its chunks', function () {
    $user = User::factory()->create();
    $doc  = makeDocumentForDelete($user);

    expect(DocumentChunk::where('document_id', $doc->id)->count())->toBe(1);

    $this->actingAs($user)->delete(route('documents.destroy', $doc));

    expect(DocumentChunk::where('document_id', $doc->id)->count())->toBe(0);
});

test('user cannot delete another users document', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $doc   = makeDocumentForDelete($owner);

    $this->actingAs($other)
        ->delete(route('documents.destroy', $doc))
        ->assertForbidden();

    expect(Document::find($doc->id))->not->toBeNull();
});
