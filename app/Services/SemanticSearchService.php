<?php

namespace App\Services;

use App\Contracts\EmbeddingProviderInterface;
use App\Enums\DocumentStatus;
use App\Models\DocumentChunk;
use App\Models\User;

class SemanticSearchService
{
    private const SIMILARITY_THRESHOLD = 0.3;

    public function __construct(private EmbeddingProviderInterface $embedder) {}

    public function hasEmbeddedChunks(User $user): bool
    {
        return DocumentChunk::whereHas(
            'document',
            fn ($q) => $q->where('user_id', $user->id)->where('status', DocumentStatus::Completed),
        )->whereNotNull('embedding')->exists();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function search(User $user, string $query, int $limit = 5): array
    {
        $queryVector = $this->embedder->embed($query);

        $chunks = DocumentChunk::with('document')
            ->whereHas(
                'document',
                fn ($q) => $q->where('user_id', $user->id)->where('status', DocumentStatus::Completed),
            )
            ->whereNotNull('embedding')
            ->get();

        $scored = [];

        foreach ($chunks as $chunk) {
            $chunkVector = json_decode($chunk->embedding, true);
            $similarity  = $this->cosineSimilarity($queryVector, $chunkVector);

            if ($similarity < self::SIMILARITY_THRESHOLD) {
                continue;
            }

            $scored[] = [
                'chunk_id'          => $chunk->id,
                'document_id'       => $chunk->document_id,
                'document_title'    => $chunk->document->title,
                'document_filename' => $chunk->document->original_filename,
                'chunk_index'       => $chunk->chunk_index,
                'content'           => $chunk->content,
                'score'             => round($similarity, 4),
                'page_number'       => $chunk->page_number,
            ];
        }

        usort($scored, fn ($a, $b) => $b['score'] <=> $a['score']);

        return array_slice($scored, 0, $limit);
    }

    /**
     * @param float[] $a
     * @param float[] $b
     */
    private function cosineSimilarity(array $a, array $b): float
    {
        $dot   = 0.0;
        $normA = 0.0;
        $normB = 0.0;

        foreach ($a as $i => $ai) {
            $bi     = $b[$i] ?? 0.0;
            $dot   += $ai * $bi;
            $normA += $ai * $ai;
            $normB += $bi * $bi;
        }

        if ($normA === 0.0 || $normB === 0.0) {
            return 0.0;
        }

        return $dot / (sqrt($normA) * sqrt($normB));
    }
}
