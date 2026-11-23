<?php

/**
 * Group trips of tourism offices. `starts_in` is in days relative to the seeding date, `persons` lists the persons of
 * each active registration and `cancelled` adds one cancelled registration.
 *
 * @return array<int, array{provider: string, title: string, program: string, starts_in: int, days: int, price: float, capacity: int, status: string, persons: array<int, int>, cancelled: bool}>
 */
return [
    ['provider' => 'office', 'title' => 'دمشق القديمة ومعلولا', 'program' => "اليوم الأول: الجامع الأموي وسوق الحميدية وقصر العظم.\nاليوم الثاني: معلولا ودير سيدة صيدنايا.", 'starts_in' => 20, 'days' => 2, 'price' => 45, 'capacity' => 25, 'status' => 'open', 'persons' => [2, 1, 3, 1, 2], 'cancelled' => true],
    ['provider' => 'office.tartus', 'title' => 'الساحل السوري: أرواد والمرقب', 'program' => "اليوم الأول: كورنيش طرطوس وجزيرة أرواد.\nاليوم الثاني: قلعة المرقب.\nاليوم الثالث: عمريت وبرج صافيتا.", 'starts_in' => 35, 'days' => 3, 'price' => 95, 'capacity' => 30, 'status' => 'open', 'persons' => [2, 2, 1, 3, 1, 2], 'cancelled' => false],
    ['provider' => 'office.aleppo', 'title' => 'حلب القديمة وقلعة سمعان', 'program' => "اليوم الأول: قلعة حلب وسوق المدينة.\nاليوم الثاني: كنيسة القديس سمعان العمودي.", 'starts_in' => 15, 'days' => 2, 'price' => 60, 'capacity' => 12, 'status' => 'full', 'persons' => [2, 2, 3, 1, 2, 2], 'cancelled' => true],
    ['provider' => 'office', 'title' => 'تدمر وقلعة الحصن', 'program' => "اليوم الأول: مدينة تدمر الأثرية.\nاليوم الثاني: متحف تدمر والقلعة.\nاليوم الثالث: قلعة الحصن ووادي النضارة.", 'starts_in' => 10, 'days' => 3, 'price' => 120, 'capacity' => 10, 'status' => 'full', 'persons' => [2, 1, 2, 2, 3], 'cancelled' => false],
    ['provider' => 'office.aleppo', 'title' => 'حماة وأفاميا', 'program' => 'نواعير حماة وقصر العظم ثم مدينة أفاميا الأثرية.', 'starts_in' => -20, 'days' => 1, 'price' => 35, 'capacity' => 20, 'status' => 'closed', 'persons' => [2, 3, 1, 2, 2, 3, 1], 'cancelled' => true],
    ['provider' => 'office', 'title' => 'بصرى والسويداء', 'program' => "اليوم الأول: المسرح الروماني في بصرى.\nاليوم الثاني: قنوات.", 'starts_in' => -5, 'days' => 2, 'price' => 50, 'capacity' => 18, 'status' => 'closed', 'persons' => [1, 2, 2, 3, 1], 'cancelled' => false],
];
