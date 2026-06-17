<?php

namespace App\Contracts;

interface AiProviderInterface
{
    public function chat(string $systemPrompt, string $userMessage): string;
}
