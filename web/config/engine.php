<?php

// Where the Flask recommendation service lives, and the shared secret for calling it.
// For deployment, set ENGINE_URL and ENGINE_API_KEY in web\.env (never commit real keys).
return [
    'url'     => env('ENGINE_URL', 'http://127.0.0.1:5001'),
    'key'     => env('ENGINE_API_KEY', 'dev-key-change-me'),
    'timeout' => 10,
];