<?php

namespace App\Services;

use App\Contracts\AiProviderInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class OllamaProvider implements AiProviderInterface
{
    public function __construct(
        private string $baseUrl,
        private string $model,
    ) {}

    public function chat(string $systemPrompt, string $userMessage): string
    {
        try {
            $response = Http::post("{$this->baseUrl}/api/chat", [
                'model'    => $this->model,
                'stream'   => false,
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user',   'content' => $userMessage],
                ],
            ]);
        } catch (ConnectionException $e) {
            throw new \RuntimeException(
                "Could not connect to Ollama. Make sure Ollama is running at {$this->baseUrl}.",
                0,
                $e
            );
        }

        if ($response->failed()) {
            throw new \RuntimeException("Ollama request failed with status {$response->status()}.");
        }

        return (string) ($response->json('message.content') ?? '');
    }
}
