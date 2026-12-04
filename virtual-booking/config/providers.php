<?php

return [
    /*
     * Simulation for demos: a delay before every API answer, and a share of API requests (0–100)
     * answered with 503 as if the system were down.
     */
    'delay_ms' => (int) env('VBP_DELAY_MS', 0),
    'failure_rate' => (int) env('VBP_FAILURE_RATE', 0),
];
