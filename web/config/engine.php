<?php

// Where the Flask recommendation service lives, and the shared secret for calling it.
// In production, Vercel injects ENGINE_URL through a private service binding.
// Keep ENGINE_API_KEY in the server-side deployment environment, never browser code.
return [
    'url'     => env('ENGINE_URL', 'http://127.0.0.1:5001'),
    'key'     => env('ENGINE_API_KEY', 'dev-key-change-me'),
    'timeout' => (int) env('ENGINE_TIMEOUT', 10),
];
