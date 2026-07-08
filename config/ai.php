<?php

return [
    'provider' => env('AI_PROVIDER', 'ollama'),
    'ollama_url' => rtrim((string) env('OLLAMA_URL', 'http://localhost:11434'), '/'),
    'ollama_model' => env('OLLAMA_MODEL', 'llama3.1'),
];
