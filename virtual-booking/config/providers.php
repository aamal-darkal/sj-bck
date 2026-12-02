<?php

/*
 * The independent providers this booking system hosts. Each one is reached under /providers/{code}
 * with its own bearer token. Tokens can be overridden with VBP_TOKEN_{CODE} (dashes as underscores).
 */

$codes = [
    'beit-alward' => 'فندق بيت الورد الدمشقي',
    'dar-alshahba' => 'فندق دار الشهباء',
    'shifa-hospital' => 'مشفى الشفاء الحديث',
    'sham-smile' => 'عيادة ابتسامة الشام',
    'ishraqa-clinic' => 'مركز إشراقة للتجميل',
    'aldad-institute' => 'معهد الضاد لتعليم العربية',
    'duroub-cars' => 'شركة دروب لتأجير السيارات',
    'khuta-sham' => 'مكتب خطى الشام للسياحة',
];

$providers = [];

foreach ($codes as $code => $name) {
    $providers[$code] = [
        'name' => $name,
        'token' => env('VBP_TOKEN_'.strtoupper(str_replace('-', '_', $code)), 'vbp-demo-'.$code),
    ];
}

return [
    'providers' => $providers,

    /*
     * Base values the ProviderSeeder resets to: the API token of each provider (VBP_TOKEN_{CODE}, default
     * vbp-demo-{code}) and the one password every provider logs in with (VBP_PASSWORD).
     * Change the password before any public deployment.
     */
    'tokens' => array_map(fn (array $provider): string => $provider['token'], $providers),
    'password' => env('VBP_PASSWORD', 'vbp-demo-password'),

    /*
     * Simulation for demos: a delay before every API answer, and a share of API requests (0–100)
     * answered with 503 as if the system were down.
     */
    'delay_ms' => (int) env('VBP_DELAY_MS', 0),
    'failure_rate' => (int) env('VBP_FAILURE_RATE', 0),
];
