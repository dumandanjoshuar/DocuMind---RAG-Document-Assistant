<?php

namespace App\Services;

use App\Enums\DocumentStatus;
use App\Models\DocumentChunk;
use App\Models\User;

class KeywordSearchService
{
    private const STOP_WORDS = [
        'a', 'an', 'the', 'and', 'or', 'but', 'if', 'in', 'on', 'at', 'to',
        'for', 'of', 'with', 'by', 'is', 'are', 'was', 'were', 'be', 'been',
        'have', 'has', 'had', 'do', 'does', 'did', 'will', 'would', 'could',
        'should', 'may', 'might', 'can', 'it', 'its', 'this', 'that', 'these',
        'those', 'not', 'no', 'so', 'as', 'up', 'out', 'from', 'into', 'about',
    ];

    /**
     * @return array<int, array{chunk_id: int, document_id: int, document_title: string, document_filename: string, chunk_index: int, content: string, score: float}>
     */
    public function search(User $user, string $query, int $limit = 20): array
    {
        $terms = $this->tokenize($query);

        if (empty($terms)) {
            return [];
        }

        $documentIds = $user->documents()
            ->where('status', DocumentStatus::Completed)
            ->pluck('id');

        if ($documentIds->isEmpty()) {
            return [];
        }

        $chunks = DocumentChunk::whereIn('document_id', $documentIds)
            ->with('document:id,title,original_filename')
            ->where(function ($query) use ($terms) {
                foreach ($terms as $term) {
                    $query->orWhere('content', 'like', '%' . $this->escapeLike($term) . '%');
                }
            })
            ->get();

        return $chunks
            ->map(fn (DocumentChunk $chunk) => [
                'chunk_id'          => $chunk->id,
                'document_id'       => $chunk->document_id,
                'document_title'    => $chunk->document->title,
                'document_filename' => $chunk->document->original_filename,
                'chunk_index'       => $chunk->chunk_index,
                'content'           => $chunk->content,
                'score'             => $this->score($chunk->content, $terms),
                'page_number'       => $chunk->page_number,
            ])
            ->sortByDesc('score')
            ->take($limit)
            ->values()
            ->toArray();
    }

    /**
     * @return array<int, string>
     */
    public function tokenize(string $query): array
    {
        preg_match_all('/\b\w{2,}\b/', strtolower($query), $matches);

        return array_values(
            array_filter($matches[0], fn (string $term) => ! in_array($term, self::STOP_WORDS, true))
        );
    }

    public function score(string $content, array $terms): float
    {
        $contentLower = strtolower($content);
        $wordCount = max(1, str_word_count($content));
        $score = 0.0;

        foreach ($terms as $term) {
            $occurrences = substr_count($contentLower, $term);
            if ($occurrences > 0) {
                $score += $occurrences / $wordCount;
            }
        }

        return round($score, 4);
    }

    private function escapeLike(string $term): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term);
    }
}
