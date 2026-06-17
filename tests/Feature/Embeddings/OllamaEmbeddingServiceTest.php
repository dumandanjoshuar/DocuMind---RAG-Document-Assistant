<?php

use App\Services\OllamaEmbeddingService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

test('returns float array from successful response', function () {
    $vector = [0.1, 0.2, 0.3];

    Http::fake([
        '*/api/embeddings' => Http::response(['embedding' => $vector], 200),
    ]);

    $service = new OllamaEmbeddingService('http://localhost:11434', 'nomic-embed-text');
    $result  = $service->embed('hello world');

    expect($result)->toBe($vector);
});

test('throws RuntimeException on connection failure', function () {
    Http::fake([
        '*/api/embeddings' => fn () => throw new ConnectionException('Connection refused'),
    ]);

    $service = new OllamaEmbeddingService('http://localhost:11434', 'nomic-embed-text');

    expect(fn () => $service->embed('hello'))->toThrow(\RuntimeException::class, 'Could not connect to Ollama');
});

test('throws RuntimeException on non-2xx response', function () {
    Http::fake([
        '*/api/embeddings' => Http::response('model not found', 404),
    ]);

    $service = new OllamaEmbeddingService('http://localhost:11434', 'nomic-embed-text');

    expect(fn () => $service->embed('hello'))->toThrow(\RuntimeException::class, '404');
});
