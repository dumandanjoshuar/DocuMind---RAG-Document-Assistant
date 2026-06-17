<?php

namespace App\Services;

use App\Contracts\AiProviderInterface;
use Illuminate\Support\Facades\Http;

class OllamaProvider implements AiProviderInterface
{
    public function __construct(
        private string $baseUrl,
        private string $model,
    ) {}

    public function chat(string $systemPrompt, string $userMessage): string
    {
        $response = Http::post("{$this->baseUrl}/api/chat", [
            'model'    => $this->model,
            'stream'   => false,
            'messages' => [
                ['role' => 'system', 'content' => $systemPrompt],
                ['role' => 'user',   'content' => $userMessage],
            ],
        ]);

        if ($response->failed()) {
            throw new \RuntimeException("Ollama request failed with status {$response->status()}.");
        }

        return (string) ($response->json('message.content') ?? '');
    }
}
