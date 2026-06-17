<?php

namespace App\Services;

use App\Contracts\EmbeddingProviderInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class OllamaEmbeddingService implements EmbeddingProviderInterface
{
    public function __construct(private string $baseUrl, private string $model) {}

    /**
     * @return float[]
     */
    public function embed(string $text): array
    {
        try {
            $response = Http::post("{$this->baseUrl}/api/embeddings", [
                'model'  => $this->model,
                'prompt' => $text,
            ]);
        } catch (ConnectionException $e) {
            throw new \RuntimeException(
                "Could not connect to Ollama at {$this->baseUrl}. Make sure Ollama is running and the embedding model '{$this->model}' is pulled.",
                0,
                $e,
            );
        }

        if ($response->failed()) {
            throw new \RuntimeException(
                "Ollama embedding request failed with status {$response->status()}. Make sure the model '{$this->model}' is pulled.",
            );
        }

        return (array) $response->json('embedding');
    }
}
