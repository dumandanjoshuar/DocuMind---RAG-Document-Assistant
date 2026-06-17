<?php

namespace App\Services;

class TextChunkerService
{
    /**
     * Split text into chunks of approximately $maxWords words.
     * Splits on paragraph breaks first; if a paragraph is still too long,
     * it falls back to splitting on sentence boundaries.
     *
     * @return array<int, string>
     */
    public function chunk(string $text, int $maxWords = 200): array
    {
        $paragraphs = preg_split('/\n{2,}/', $text) ?: [];

        $chunks = [];

        foreach ($paragraphs as $paragraph) {
            $paragraph = trim($paragraph);

            if ($paragraph === '') {
                continue;
            }

            if ($this->wordCount($paragraph) <= $maxWords) {
                $chunks[] = $paragraph;
                continue;
            }

            // Paragraph too long — split on sentence boundaries
            $sentences = preg_split('/(?<=[.!?])\s+/', $paragraph) ?: [];
            $buffer = '';

            foreach ($sentences as $sentence) {
                $sentence = trim($sentence);
                if ($sentence === '') {
                    continue;
                }

                $candidate = $buffer === '' ? $sentence : $buffer.' '.$sentence;

                if ($this->wordCount($candidate) > $maxWords && $buffer !== '') {
                    $chunks[] = $buffer;
                    $buffer = $sentence;
                } else {
                    $buffer = $candidate;
                }
            }

            if ($buffer !== '') {
                $chunks[] = $buffer;
            }
        }

        return array_values(array_filter($chunks, fn (string $c) => trim($c) !== ''));
    }

    private function wordCount(string $text): int
    {
        return str_word_count($text);
    }
}
