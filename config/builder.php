<?php
return [
    'gemini_key'   => env('GEMINI_API_KEY'),
    'gemini_fallback' => env('GEMINI_FALLBACK_MODEL'),
    'serper_key' => env('SERPER_API_KEY'),
    'gemini_model' => env('GEMINI_MODEL', 'gemini-2.5-flash'),
];
