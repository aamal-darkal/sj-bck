<?php

/**
 * The activity level of the demo services that move the tourist around: provider key => service code => level.
 * Services not listed here have none.
 *
 * @return array<string, array<int, string>>
 */
return [
    'guide' => [1 => 'normal', 2 => 'normal', 3 => 'normal'],
    'guide.tartus' => [1 => 'active', 2 => 'normal'],
    'office' => [1 => 'normal', 2 => 'active', 3 => 'active'],
    'office.aleppo' => [1 => 'active', 2 => 'active'],
    'office.tartus' => [1 => 'active', 2 => 'normal'],
];
