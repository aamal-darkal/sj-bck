<?php

/**
 * The treatment of each demo medical service, in its worst case: provider key => service code => consecutive phases,
 * each [days, highest activity level allowed (null = no activity)].
 *
 * @return array<string, array<int, array<int, array{0: int, 1: string|null}>>>
 */
return [
    'hospital' => [
        1 => [[2, null], [5, 'calm'], [7, 'normal']],
        2 => [[1, null], [7, 'calm'], [14, 'normal']],
        3 => [[1, null], [7, 'calm'], [14, 'normal']],
    ],
    'hospital.eyes' => [
        1 => [[1, null], [3, 'calm'], [3, 'normal']],
        2 => [[1, null], [2, 'calm'], [3, 'normal']],
        3 => [[2, null], [5, 'calm'], [7, 'normal']],
    ],
    'hospital.aleppo' => [
        1 => [[2, null], [5, 'calm']],
        2 => [[3, null], [10, 'calm'], [14, 'normal']],
    ],
    'medical' => [
        1 => [[1, 'active']],
        2 => [[1, 'active']],
        3 => [[1, 'normal']],
    ],
    'medical.homs' => [
        1 => [[1, 'active']],
        2 => [[1, 'active']],
    ],
    'dental' => [
        1 => [[1, 'active']],
        2 => [[5, 'normal']],
        3 => [[1, 'calm'], [3, 'normal']],
    ],
    'dental.aleppo' => [
        1 => [[1, 'calm'], [3, 'normal']],
        2 => [[1, 'calm'], [3, 'normal']],
        3 => [[1, 'active']],
    ],
    'dental.latakia' => [
        1 => [[1, 'active']],
        2 => [[1, 'active']],
        3 => [[3, 'normal']],
    ],
    'cosmetic' => [
        1 => [[1, null], [7, 'calm'], [7, 'normal']],
        2 => [[1, 'calm']],
        3 => [[2, null], [7, 'calm'], [7, 'normal']],
    ],
    'cosmetic.aleppo' => [
        1 => [[1, null], [5, 'calm'], [5, 'normal']],
        2 => [[1, 'calm']],
        3 => [[1, 'normal']],
    ],
    'physio' => [
        1 => [[10, 'normal']],
        2 => [[12, 'calm']],
        3 => [[8, 'calm']],
    ],
    'physio.homs' => [
        1 => [[6, 'normal']],
        2 => [[8, 'calm']],
    ],
];
