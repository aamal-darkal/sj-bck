<?php

/*
 * Base values the ProviderSeeder resets to. The API token of each provider is VBP_TOKEN_{CODE}
 * (dashes as underscores), default vbp-demo-{code}; the platform's seeded integrations use the defaults.
 * All providers log in with the one VBP_PASSWORD: change it before any public deployment.
 */

$codes = [
    'beit-alward', 'dar-alshahba', 'shifa-hospital', 'sham-smile',
    'ishraqa-clinic', 'aldad-institute', 'duroub-cars', 'khuta-sham',
];

$tokens = [];

foreach ($codes as $code) {
    $tokens[$code] = env('VBP_TOKEN_'.strtoupper(str_replace('-', '_', $code)), 'vbp-demo-'.$code);
}

return [
    'tokens' => $tokens,
    'password' => env('VBP_PASSWORD', 'vbp-demo-password'),

    /*
     * Simulation for demos: a delay before every API answer, and a share of API requests (0–100)
     * answered with 503 as if the system were down.
     */
    'delay_ms' => (int) env('VBP_DELAY_MS', 0),
    'failure_rate' => (int) env('VBP_FAILURE_RATE', 0),
];
