<?php

/**
 * Transport modes with an estimated price per kilometre in USD for one vehicle, and the passengers one vehicle carries.
 *
 * @return array<int, array{name: string, price_per_km: float, capacity: int}>
 */
return [
    ['name' => 'سيارة خاصة', 'price_per_km' => 0.08, 'capacity' => 4],
    ['name' => 'تكسي', 'price_per_km' => 0.30, 'capacity' => 4],
    ['name' => 'باص نقل عام (بولمان)', 'price_per_km' => 0.60, 'capacity' => 50],
    ['name' => 'سيارة مستأجرة', 'price_per_km' => 0.12, 'capacity' => 4],
];
