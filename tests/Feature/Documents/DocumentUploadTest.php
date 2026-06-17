<?php

use App\Enums\DocumentStatus;
use App\Jobs\ProcessDocumentJob;
use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
    Queue::fake();
});

test('guests are redirected to login when visiting documents', function () {
    $this->get(route('documents.index'))
        ->assertRedirect(route('login'));
});

test('guests cannot upload a document', function () {
    $this->post(route('documents.store'), [
        'file' => UploadedFile::fake()->create('test.txt', 10, 'text/plain'),
    ])->assertRedirect(route('login'));
});

test('authenticated user can view documents index', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('documents.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('documents/Index'));
});

test('authenticated user can upload a txt file', function () {
    $user = User::factory()->create();
    $file = UploadedFile::fake()->createWithContent('sample.txt', "Hello world.\n\nThis is a test document.");

    $this->actingAs($user)
        ->post(route('documents.store'), ['file' => $file])
        ->assertRedirect(route('documents.index'));

    $document = Document::first();

    expect($document)->not->toBeNull()
        ->and($document->user_id)->toBe($user->id)
        ->and($document->original_filename)->toBe('sample.txt')
        ->and($document->status)->toBe(DocumentStatus::Pending);

    Storage::disk('local')->assertExists($document->storage_path);

    Queue::assertPushed(ProcessDocumentJob::class);
});

test('upload is rejected for unsupported file types', function () {
    $user = User::factory()->create();
    $file = UploadedFile::fake()->create('document.docx', 100, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');

    $this->actingAs($user)
        ->post(route('documents.store'), ['file' => $file])
        ->assertSessionHasErrors('file');

    expect(Document::count())->toBe(0);
});

test('authenticated user can upload a pdf file', function () {
    $user = User::factory()->create();
    $file = UploadedFile::fake()->create('report.pdf', 50, 'application/pdf');

    $this->actingAs($user)
        ->post(route('documents.store'), ['file' => $file])
        ->assertRedirect(route('documents.index'));

    $document = Document::first();

    expect($document)->not->toBeNull()
        ->and($document->user_id)->toBe($user->id)
        ->and($document->original_filename)->toBe('report.pdf')
        ->and($document->mime_type)->toBe('application/pdf')
        ->and($document->status)->toBe(DocumentStatus::Pending);

    Queue::assertPushed(ProcessDocumentJob::class);
});

test('upload is rejected when no file is provided', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('documents.store'), [])
        ->assertSessionHasErrors('file');
});

test('upload is rejected when file exceeds 10 mb', function () {
    $user = User::factory()->create();
    $file = UploadedFile::fake()->create('big.txt', 10241, 'text/plain');

    $this->actingAs($user)
        ->post(route('documents.store'), ['file' => $file])
        ->assertSessionHasErrors('file');
});

test('user only sees their own documents on the index', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    Document::create([
        'user_id' => $userA->id,
        'title' => 'UserA Doc',
        'original_filename' => 'a.txt',
        'storage_path' => 'documents/a.txt',
        'size' => 100,
        'status' => DocumentStatus::Completed,
    ]);

    $response = $this->actingAs($userB)
        ->get(route('documents.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('documents/Index')
            ->where('documents.data', [])
        );
});
