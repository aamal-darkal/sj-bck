<?php

/**
 * Main categories with their trip types and sub categories. Keys are internal codes used by other data files.
 *
 * `offers_group_trips` marks the categories whose providers may publish group trips.
 * `trip_types` maps a trip type to its `is_anchor` flag (anchor = the entity chosen in the first planning stage).
 *
 * @return array<string, array{name: string, offers_group_trips?: bool, trip_types: array<string, bool>, sub_categories: array<string, string>}>
 */
return [
    'hotel' => [
        'name' => 'فندق',
        'trip_types' => ['tourism' => false, 'medical' => false, 'educational' => false],
        'sub_categories' => [
            'five_star' => 'فندق خمس نجوم',
            'heritage' => 'فندق تراثي',
            'apartments' => 'شقق فندقية',
            'budget' => 'فندق اقتصادي',
        ],
    ],
    'restaurant' => [
        'name' => 'مطعم',
        'trip_types' => ['tourism' => false, 'medical' => false, 'educational' => false],
        'sub_categories' => [
            'oriental' => 'مطعم شرقي',
            'grill' => 'مطعم مشاوي',
            'seafood' => 'مطعم مأكولات بحرية',
            'cafe' => 'مقهى تراثي',
        ],
    ],
    'hospital' => [
        'name' => 'مشفى',
        'trip_types' => ['medical' => true],
        'sub_categories' => [
            'general' => 'مشفى عام',
            'eyes' => 'مشفى عيون',
            'cardiac' => 'مشفى قلبية',
        ],
    ],
    'medical_center' => [
        'name' => 'مركز طبي',
        'trip_types' => ['medical' => true],
        'sub_categories' => [
            'lab' => 'مركز تحاليل وأشعة',
            'checkup' => 'مركز فحص شامل',
        ],
    ],
    'dental' => [
        'name' => 'عيادة أسنان',
        'trip_types' => ['medical' => true],
        'sub_categories' => [
            'orthodontics' => 'تقويم الأسنان',
            'implants' => 'زراعة الأسنان',
            'cosmetic' => 'تجميل الأسنان',
        ],
    ],
    'cosmetic' => [
        'name' => 'عيادة تجميل',
        'trip_types' => ['medical' => true],
        'sub_categories' => [
            'surgical' => 'جراحة تجميلية',
            'non_surgical' => 'تجميل غير جراحي',
            'hair' => 'زراعة الشعر',
        ],
    ],
    'physio' => [
        'name' => 'مركز علاج فيزيائي',
        'trip_types' => ['medical' => true],
        'sub_categories' => [
            'sports' => 'تأهيل رياضي',
            'neuro' => 'تأهيل عصبي',
            'hydro' => 'علاج مائي',
        ],
    ],
    'university' => [
        'name' => 'جامعة',
        'trip_types' => ['educational' => true],
        'sub_categories' => [
            'public' => 'جامعة حكومية',
            'private' => 'جامعة خاصة',
        ],
    ],
    'institute' => [
        'name' => 'معهد',
        'trip_types' => ['educational' => true],
        'sub_categories' => [
            'arabic' => 'معهد لغة عربية',
            'languages' => 'معهد لغات أجنبية',
            'vocational' => 'معهد مهني',
            'sharia' => 'معهد علوم شرعية',
        ],
    ],
    'car_rental' => [
        'name' => 'تأجير سيارات',
        'trip_types' => ['tourism' => false, 'medical' => false, 'educational' => false],
        'sub_categories' => [
            'sedan' => 'سيارات سياحية',
            'family' => 'سيارات عائلية وفانات',
        ],
    ],
    'tour_guide' => [
        'name' => 'مرشد سياحي',
        'trip_types' => ['tourism' => false],
        'sub_categories' => [
            'heritage' => 'مرشد آثار وتاريخ',
            'nature' => 'مرشد طبيعة ومشي',
        ],
    ],
    'tourism_office' => [
        'name' => 'مكتب سياحي',
        'offers_group_trips' => true,
        'trip_types' => ['tourism' => false],
        'sub_categories' => [
            'domestic' => 'رحلات داخلية',
            'religious' => 'رحلات دينية',
        ],
    ],
];
