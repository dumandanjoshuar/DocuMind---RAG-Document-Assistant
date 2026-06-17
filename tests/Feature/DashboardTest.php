<?php

use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Models\DocumentChunk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guests are redirected to the login page', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Dashboard'));
});

test('dashboard returns correct stats for the authenticated user', function () {
    $user = User::factory()->create();

    $completed = Document::create([
        'user_id' => $user->id, 'title' => 'A', 'original_filename' => 'a.txt',
        'storage_path' => 'documents/a.txt', 'size' => 10,
        'status' => DocumentStatus::Completed, 'chunk_count' => 2,
    ]);

    DocumentChunk::create(['document_id' => $completed->id, 'chunk_index' => 0, 'content' => 'foo', 'word_count' => 1]);
    DocumentChunk::create(['document_id' => $completed->id, 'chunk_index' => 1, 'content' => 'bar', 'word_count' => 1]);

    Document::create([
        'user_id' => $user->id, 'title' => 'B', 'original_filename' => 'b.txt',
        'storage_path' => 'documents/b.txt', 'size' => 10,
        'status' => DocumentStatus::Failed,
    ]);

    Document::create([
        'user_id' => $user->id, 'title' => 'C', 'original_filename' => 'c.txt',
        'storage_path' => 'documents/c.txt', 'size' => 10,
        'status' => DocumentStatus::Pending,
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page
            ->component('Dashboard')
            ->where('total_documents', 3)
            ->where('completed_count', 1)
            ->where('failed_count', 1)
            ->where('processing_count', 1)
            ->where('total_chunks', 2)
        );
});

test('dashboard stats count only the authenticated users documents', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    Document::create([
        'user_id' => $userA->id, 'title' => 'UserA Doc', 'original_filename' => 'x.txt',
        'storage_path' => 'documents/x.txt', 'size' => 10,
        'status' => DocumentStatus::Completed,
    ]);

    $this->actingAs($userB)
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page
            ->where('total_documents', 0)
            ->where('completed_count', 0)
        );
});

test('recent documents list contains at most 5 entries', function () {
    $user = User::factory()->create();

    foreach (range(1, 7) as $i) {
        Document::create([
            'user_id' => $user->id, 'title' => "Doc {$i}", 'original_filename' => "doc{$i}.txt",
            'storage_path' => "documents/doc{$i}.txt", 'size' => 10,
            'status' => DocumentStatus::Completed,
        ]);
    }

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page->has('recent_documents', 5));
});
