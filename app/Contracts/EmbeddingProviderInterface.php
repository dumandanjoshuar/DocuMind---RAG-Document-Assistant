<?php

namespace App\Contracts;

interface EmbeddingProviderInterface
{
    /**
     * @return float[]
     */
    public function embed(string $text): array;
}
