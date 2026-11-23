<?php

/**
 * Reusable weekly opening profiles. Days: 0 = Saturday, 1 = Sunday ... 6 = Friday. A missing day means closed.
 *
 * @return array<string, array{days: array<int, int>, opens_at: string, closes_at: string}>
 */
return [
    'all_day' => ['days' => [0, 1, 2, 3, 4, 5, 6], 'opens_at' => '00:00', 'closes_at' => '23:59'],
    'museum' => ['days' => [0, 1, 2, 4, 5, 6], 'opens_at' => '09:00', 'closes_at' => '16:00'],
    'site' => ['days' => [0, 1, 2, 3, 4, 5, 6], 'opens_at' => '09:00', 'closes_at' => '17:00'],
    'market' => ['days' => [0, 1, 2, 3, 4, 5], 'opens_at' => '10:00', 'closes_at' => '20:00'],
    'mosque' => ['days' => [0, 1, 2, 3, 4, 5, 6], 'opens_at' => '08:00', 'closes_at' => '20:00'],
    'monastery' => ['days' => [0, 1, 2, 3, 4, 5, 6], 'opens_at' => '08:00', 'closes_at' => '18:00'],
    'restaurant' => ['days' => [0, 1, 2, 3, 4, 5, 6], 'opens_at' => '11:00', 'closes_at' => '23:30'],
    'clinic' => ['days' => [0, 1, 2, 3, 4, 5], 'opens_at' => '09:00', 'closes_at' => '20:00'],
    'university' => ['days' => [1, 2, 3, 4, 5], 'opens_at' => '08:00', 'closes_at' => '16:00'],
    'institute' => ['days' => [0, 1, 2, 3, 4, 5], 'opens_at' => '09:00', 'closes_at' => '20:00'],
    'rental' => ['days' => [0, 1, 2, 3, 4, 5, 6], 'opens_at' => '08:00', 'closes_at' => '22:00'],
    'guide' => ['days' => [0, 1, 2, 3, 4, 5, 6], 'opens_at' => '08:00', 'closes_at' => '20:00'],
    'office' => ['days' => [0, 1, 2, 3, 4, 5], 'opens_at' => '09:00', 'closes_at' => '18:00'],
];
