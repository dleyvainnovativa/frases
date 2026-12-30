<?php

return [
    'key' => env('OPENAI_API_KEY'),
    'url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
    'model' => env('OPENAI_MODEL', 'gpt-6.2-sol'),
    'reasoning_effort' => env('OPENAI_REASONING_EFFORT', 'medium'),
    // Includes the model's hidden reasoning, which is billed as output.
    'max_output_tokens' => (int) env('OPENAI_MAX_OUTPUT_TOKENS', 25000),

    // US dollars per million tokens, from OpenAI's pricing page on 2026-12-30.
    // Update them when OpenAI does. A model without prices is used, but its cost shows as unknown.
    'prices' => [
        'gpt-6.2-sol' => ['input' => 2.00, 'cached' => 0.10, 'output' => 10.00],
        'gpt-6.1-sol' => ['input' => 2.00, 'cached' => 0.10, 'output' => 10.00],
        'gpt-6.1-terra' => ['input' => 1.00, 'cached' => 0.05, 'output' => 5.00],
        'gpt-6.2-astra' => ['input' => 8.00, 'cached' => 0.40, 'output' => 40.00],
    ],

    // Pesos per dollar, to show costs in pesos. OpenAI charges in dollars, and that is what is stored.
    // Banco de México's FIX rate was 20.0067 on 2026-12-30.
    'pesos_per_dollar' => 20.00,

    // Calls to OpenAI for one operation, counting the first, and how long to wait for an answer.
    'max_attempts' => 3,
    'timeout_minutes' => 15,

    'limits' => [
        'requests_per_minute' => (int) env('AI_REQUESTS_PER_MINUTE', 15),
        'operations_per_day' => (int) env('AI_OPERATIONS_PER_DAY', 200),
    ],
];
