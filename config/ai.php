<?php

return [

    'provider' => env('AI_PROVIDER', 'ollama'),

    'ollama' => [
        'base_url' => env('OLLAMA_BASE_URL', 'http://localhost:11434'),
        'model'    => env('OLLAMA_CHAT_MODEL', 'llama3.2:3b'),
    ],

    'embedding' => [
        'model' => env('OLLAMA_EMBEDDING_MODEL', 'nomic-embed-text'),
    ],

];
