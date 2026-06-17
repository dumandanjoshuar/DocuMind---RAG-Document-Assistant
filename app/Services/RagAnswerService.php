<?php

namespace App\Services;

use App\Contracts\AiProviderInterface;
use App\Models\User;

class RagAnswerService
{
    public function __construct(
        private KeywordSearchService $search,
        private AiProviderInterface $ai,
    ) {}

    /**
     * @return array{answer: string, sources: array<int, array<string, mixed>>}
     */
    public function answer(User $user, string $question): array
    {
        $chunks = $this->search->search($user, $question, 5);

        if (empty($chunks)) {
            return [
                'answer'  => 'I could not find an answer in your uploaded documents.',
                'sources' => [],
            ];
        }

        $systemPrompt = $this->buildSystemPrompt($chunks);
        $answer       = $this->ai->chat($systemPrompt, $question);

        return [
            'answer'  => $answer,
            'sources' => $chunks,
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $chunks
     */
    private function buildSystemPrompt(array $chunks): string
    {
        $context = collect($chunks)
            ->map(function (array $chunk, int $i): string {
                $num   = $i + 1;
                $title = $chunk['document_title'];
                $index = $chunk['chunk_index'] + 1;
                return "[{$num}] From \"{$title}\" (Chunk #{$index}):\n{$chunk['content']}";
            })
            ->implode("\n\n");

        return <<<PROMPT
You are a helpful assistant. Answer the user's question based ONLY on the document excerpts below. If the answer is not found in the provided context, respond with exactly: "I could not find an answer in your uploaded documents." Do not use prior knowledge or make up information.

Context:
{$context}
PROMPT;
    }
}
