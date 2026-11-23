<?php

/**
 * Demo services per provider (keys of providers.php). Prices are in USD.
 *
 * Each row: [service code, template code, name, price, pricing unit, duration in minutes, field values in the order
 * of the template fields (null = optional field left empty), interest codes].
 *
 * The service code is unique inside its provider and is used in the create-booking path of the Virtual Booking
 * Provider. Never change or reuse a code; give a new service the next free number.
 *
 * @return array<string, array<int, array{0: int, 1: string, 2: string, 3: float|int, 4: string, 5: int|null, 6: array<int, mixed>, 7: array<int, string>}>>
 */
return [
    'hotel' => [
        [1, 'hotel_room', 'غرفة مفردة', 70, 'per_night', null, ['مفردة', 1, true, '14:00', '12:00', 'تكييف، واي فاي'], []],
        [2, 'hotel_room', 'غرفة مزدوجة بإطلالة', 95, 'per_night', null, ['مزدوجة', 2, true, '14:00', '12:00', 'تكييف، واي فاي، إطلالة على المدينة'], ['panorama']],
        [3, 'hotel_room', 'جناح ملكي', 150, 'per_night', null, ['جناح', 4, true, '14:00', '12:00', 'صالون، جاكوزي، واي فاي'], []],
        [4, 'hotel_room', 'غرفة عائلية', 120, 'per_night', null, ['عائلية', 4, true, '14:00', '12:00', null], ['family']],
    ],
    'integrated' => [
        [1, 'hotel_room', 'غرفة مزدوجة تراثية', 65, 'per_night', null, ['مزدوجة', 2, true, '13:00', '11:00', 'سقف خشبي مزخرف، واي فاي'], ['architecture', 'history']],
        [2, 'hotel_room', 'غرفة ثلاثية تطل على الباحة', 85, 'per_night', null, ['ثلاثية', 3, true, '13:00', '11:00', 'إطلالة على البحرة'], ['architecture']],
        [3, 'hotel_room', 'جناح الياسمين التراثي', 110, 'per_night', null, ['جناح', 3, true, '13:00', '11:00', null], ['architecture']],
    ],
    'hotel.aleppo' => [
        [1, 'hotel_room', 'غرفة مفردة حلبية', 40, 'per_night', null, ['مفردة', 1, true, '13:00', '11:00', 'تكييف'], ['architecture']],
        [2, 'hotel_room', 'غرفة مزدوجة قرب القلعة', 60, 'per_night', null, ['مزدوجة', 2, true, '13:00', '11:00', 'إطلالة على القلعة'], ['architecture', 'panorama']],
        [3, 'hotel_room', 'غرفة عائلية تراثية', 85, 'per_night', null, ['عائلية', 4, true, '13:00', '11:00', null], ['family']],
    ],
    'hotel.latakia' => [
        [1, 'hotel_room', 'غرفة مزدوجة بحرية', 80, 'per_night', null, ['مزدوجة', 2, true, '14:00', '12:00', 'شرفة على البحر'], ['beaches']],
        [2, 'hotel_apartment', 'شقة غرفة نوم واحدة', 70, 'per_night', null, [1, 3, true, '14:00', 2], ['beaches']],
        [3, 'hotel_apartment', 'شقة غرفتي نوم', 100, 'per_night', null, [2, 5, true, '14:00', 2], ['beaches', 'family']],
        [4, 'hotel_apartment', 'شقة طلابية شهرية', 45, 'per_night', null, [1, 2, true, '14:00', 30], []],
    ],
    'hotel.palmyra' => [
        [1, 'hotel_room', 'غرفة مفردة اقتصادية', 25, 'per_night', null, ['مفردة', 1, false, '13:00', '11:00', null], ['archaeology']],
        [2, 'hotel_room', 'غرفة مزدوجة اقتصادية', 35, 'per_night', null, ['مزدوجة', 2, true, '13:00', '11:00', 'تكييف'], ['archaeology']],
        [3, 'hotel_room', 'غرفة ثلاثية اقتصادية', 45, 'per_night', null, ['ثلاثية', 3, true, '13:00', '11:00', null], []],
    ],
    'restaurant' => [
        [1, 'restaurant_meal', 'غداء دمشقي تقليدي', 12, 'per_person', 90, ['دمشقي تقليدي', 'شاكرية، فتة، كبة لبنية', true, 'https://example.com/liwan/menu'], ['food']],
        [2, 'restaurant_meal', 'فطور شامي', 6, 'per_person', 60, ['شرقي', 'فول، فتة حمص، مربيات', true, null], ['food']],
        [3, 'restaurant_event', 'عزيمة عائلية في الباحة', 15, 'per_person', 150, [10, 60, 'مقبلات، أوزي، حلويات شامية', true], ['food', 'family']],
    ],
    'restaurant.aleppo' => [
        [1, 'restaurant_meal', 'تشكيلة كبب حلبية', 11, 'per_person', 90, ['حلبي', 'كبة سفرجلية، كبة مشوية', false, null], ['food']],
        [2, 'restaurant_meal', 'مشاوٍ حلبية مشكّلة', 14, 'per_person', 90, ['مشاوي', 'كباب حلبي، كباب بالكرز', false, null], ['food']],
        [3, 'restaurant_event', 'وليمة حلبية للمجموعات', 18, 'per_person', 150, [15, 80, 'كبب، محاشٍ، مشاوٍ، معمول', true], ['food']],
    ],
    'restaurant.latakia' => [
        [1, 'restaurant_meal', 'وجبة سمك طازج', 20, 'per_person', 90, ['مأكولات بحرية', 'سمك مشوي، صيادية', false, null], ['food', 'beaches']],
        [2, 'restaurant_meal', 'صحن قريدس', 25, 'per_person', 90, ['مأكولات بحرية', 'قريدس مقلي ومشوي', false, null], ['food']],
    ],
    'restaurant.hama' => [
        [1, 'restaurant_meal', 'مشاوٍ على العاصي', 10, 'per_person', 90, ['مشاوي', 'شيش طاووق، كباب', false, null], ['food']],
        [2, 'restaurant_meal', 'حلاوة الجبن وقهوة', 5, 'per_person', 45, ['شرقي', 'حلاوة الجبن الحموية', true, null], ['food']],
    ],
    'restaurant.tartus' => [
        [1, 'restaurant_meal', 'وجبة بحرية على الكورنيش', 18, 'per_person', 90, ['مأكولات بحرية', 'سلطان إبراهيم، حبار', false, null], ['food', 'beaches']],
        [2, 'restaurant_meal', 'طبق نباتي ساحلي', 8, 'per_person', 60, ['نباتي', 'برغل، سليق، مقبلات', true, null], ['food']],
    ],
    'hospital' => [
        [1, 'surgery', 'استئصال المرارة بالمنظار', 900, 'fixed', 120, ['جراحة عامة', 2, 'عام', true, 'يلزم صيام 8 ساعات'], []],
        [2, 'surgery', 'تنظير مفصل الركبة', 1100, 'fixed', 120, ['جراحة عظمية', 1, 'نصفي', true, null], []],
        [3, 'surgery', 'جراحة فتق', 700, 'fixed', 90, ['جراحة عامة', 1, 'نصفي', true, null], []],
    ],
    'hospital.eyes' => [
        [1, 'lasik', 'تصحيح بصر LASIK', 600, 'fixed', 60, ['LASIK', true, 3, 3], []],
        [2, 'lasik', 'تصحيح بصر Femto-LASIK', 850, 'fixed', 60, ['Femto-LASIK', true, 3, 2], []],
        [3, 'lasik', 'تصحيح بصر PRK', 650, 'fixed', 60, ['PRK', true, 4, 7], []],
    ],
    'hospital.aleppo' => [
        [1, 'surgery', 'قثطرة قلبية', 1400, 'fixed', 120, ['جراحة قلبية', 2, 'موضعي', true, null], []],
        [2, 'surgery', 'جراحة ديسك قطني', 1500, 'fixed', 180, ['جراحة عصبية', 3, 'عام', true, null], []],
    ],
    'medical' => [
        [1, 'checkup', 'فحص أساسي', 40, 'fixed', 60, ['أساسي', 'تعداد دم، سكر، شحوم', true, 1], []],
        [2, 'checkup', 'فحص متقدم', 90, 'fixed', 120, ['متقدم', 'تحاليل دم، تخطيط قلب، إيكو بطن', true, 2], []],
        [3, 'checkup', 'فحص شامل', 180, 'fixed', 180, ['شامل', 'تحاليل كاملة، إيكو قلب، صورة صدر', true, 3], []],
    ],
    'medical.homs' => [
        [1, 'checkup', 'باقة تحاليل أساسية', 30, 'fixed', 45, ['أساسي', 'تعداد دم، وظائف كبد وكلية', true, 1], []],
        [2, 'checkup', 'باقة تحاليل وأشعة', 75, 'fixed', 90, ['متقدم', 'تحاليل دم، صورة صدر', false, 2], []],
    ],
    'dental' => [
        [1, 'dental_treatment', 'تبييض أسنان', 80, 'fixed', 60, ['تبييض', 1, 60, null], []],
        [2, 'dental_treatment', 'ابتسامة هوليود', 1200, 'fixed', 90, ['ابتسامة هوليود (فينير)', 3, 90, 24], []],
        [3, 'dental_implant', 'زرعة سن Straumann', 500, 'fixed', 90, ['Straumann', 2, 12, true, 10], []],
    ],
    'dental.aleppo' => [
        [1, 'dental_implant', 'زرعة سن Osstem', 300, 'fixed', 90, ['Osstem', 2, 12, false, 5], []],
        [2, 'dental_implant', 'زرعة سن MIS مع التاج', 400, 'fixed', 90, ['MIS', 2, 12, true, 7], []],
        [3, 'dental_treatment', 'تقويم شفاف', 900, 'fixed', 45, ['تقويم شفاف', 8, 45, 12], []],
    ],
    'dental.latakia' => [
        [1, 'dental_treatment', 'تنظيف وتلميع', 20, 'per_session', 45, ['تنظيف وتلميع', 1, 45, null], []],
        [2, 'dental_treatment', 'حشوة تجميلية', 25, 'per_session', 45, ['حشوة تجميلية', 1, 45, 12], []],
        [3, 'dental_treatment', 'تلبيسة زيركون', 120, 'fixed', 60, ['تلبيسة زيركون', 2, 60, 36], []],
    ],
    'cosmetic' => [
        [1, 'cosmetic_procedure', 'تجميل أنف', 1200, 'fixed', 150, ['تجميل أنف', 1, 'عام', 10, 'د. نادين العظم'], []],
        [2, 'cosmetic_procedure', 'حقن بوتوكس', 120, 'per_session', 30, ['بوتوكس', 1, 'بدون', 0, null], []],
        [3, 'cosmetic_procedure', 'شفط دهون', 1300, 'fixed', 150, ['شفط دهون', 1, 'عام', 7, null], []],
    ],
    'cosmetic.aleppo' => [
        [1, 'cosmetic_procedure', 'زراعة شعر', 900, 'fixed', 360, ['زراعة شعر', 1, 'موضعي', 5, 'د. زياد المصري'], []],
        [2, 'cosmetic_procedure', 'حقن فيلر', 150, 'per_session', 45, ['فيلر', 1, 'موضعي', 1, null], []],
        [3, 'cosmetic_procedure', 'ليزر إزالة شعر', 35, 'per_session', 45, ['ليزر إزالة شعر', 6, 'بدون', 0, null], []],
    ],
    'physio' => [
        [1, 'physio_sessions', 'تأهيل إصابات رياضية', 15, 'per_session', 60, ['إصابات رياضية', 10, 60, false], []],
        [2, 'physio_sessions', 'تأهيل عصبي', 18, 'per_session', 60, ['تأهيل عصبي', 12, 60, true], []],
        [3, 'physio_sessions', 'تأهيل بعد العمليات', 16, 'per_session', 45, ['تأهيل بعد العمليات', 8, 45, true], []],
    ],
    'physio.homs' => [
        [1, 'physio_sessions', 'علاج مائي', 20, 'per_session', 45, ['علاج مائي', 6, 45, false], []],
        [2, 'physio_sessions', 'علاج آلام الظهر والرقبة', 12, 'per_session', 45, ['آلام الظهر والرقبة', 8, 45, false], []],
    ],
    'university' => [
        [1, 'university_program', 'ماجستير إدارة أعمال', 2200, 'fixed', null, ['ماجستير', 'إدارة أعمال', 'الإنكليزية', '2027-09-19', '2028-06-15', 'الجمعة والسبت', 'https://example.com/yasmin/mba'], []],
        [2, 'university_program', 'فصل تبادل في اللغويات', 900, 'fixed', null, ['فصل تبادل', 'اللغة العربية وآدابها', 'العربية', '2027-02-14', '2027-06-17', 'الجمعة والسبت', null], []],
        [3, 'student_housing', 'سكن طلابي غرفة مفردة', 8, 'per_night', null, ['مفردة', false, '2027-01-15', 1], []],
        [4, 'student_housing', 'سكن طلابي غرفة مزدوجة', 5, 'per_night', null, ['مزدوجة', false, '2027-01-15', 1], []],
    ],
    'university.aleppo' => [
        [1, 'university_program', 'دبلوم ترميم آثار', 1100, 'fixed', null, ['دبلوم', 'ترميم الآثار', 'العربية', '2027-09-19', '2028-06-15', 'الجمعة والسبت', null], []],
        [2, 'university_program', 'دورة صيفية في هندسة العمارة', 450, 'fixed', null, ['دورة صيفية', 'العمارة الإسلامية', 'الإنكليزية', '2027-07-04', '2027-08-19', 'الجمعة والسبت', null], []],
        [3, 'student_housing', 'سكن الميدان غرفة مزدوجة', 4, 'per_night', null, ['مزدوجة', false, '2027-06-20', 2], []],
    ],
    'university.latakia' => [
        [1, 'university_program', 'ماجستير علوم بحرية', 1500, 'fixed', null, ['ماجستير', 'علوم البيئة البحرية', 'الإنكليزية', '2027-09-19', '2028-06-15', 'الجمعة والسبت', null], []],
        [2, 'student_housing', 'سكن الموج غرفة ثلاثية', 3, 'per_night', null, ['ثلاثية', false, '2027-08-25', 1], []],
    ],
    'institute' => [
        [1, 'language_course', 'العربية للمبتدئين', 350, 'per_person', null, ['العربية لغير الناطقين بها', 'مبتدئ', '2027-02-14', '2027-05-13', 15, '09:00', true], []],
        [2, 'language_course', 'العربية للمتوسطين', 420, 'per_person', null, ['العربية لغير الناطقين بها', 'متوسط', '2027-02-14', '2027-06-10', 15, '13:00', true], []],
        [3, 'language_course', 'العربية للمتقدمين', 600, 'per_person', null, ['العربية لغير الناطقين بها', 'متقدم', '2027-06-20', '2027-09-30', 20, '09:00', true], []],
        [4, 'language_course', 'دورة عربية صيفية مكثفة', 500, 'per_person', null, ['العربية لغير الناطقين بها', 'مبتدئ', '2027-07-04', '2027-08-26', 20, '14:00', true], []],
    ],
    'institute.languages' => [
        [1, 'language_course', 'إنكليزية متوسط', 180, 'per_person', null, ['الإنكليزية', 'متوسط', '2027-02-07', '2027-04-29', 10, '16:00', true], []],
        [2, 'language_course', 'فرنسية مبتدئ', 170, 'per_person', null, ['الفرنسية', 'مبتدئ', '2027-03-21', '2027-06-17', 10, '17:00', true], []],
        [3, 'language_course', 'روسية مبتدئ', 160, 'per_person', null, ['الروسية', 'مبتدئ', '2027-03-21', '2027-06-17', 10, '10:00', false], []],
    ],
    'institute.aleppo' => [
        [1, 'vocational_course', 'صناعة صابون الغار', 150, 'per_person', null, ['صناعة صابون الغار', '2027-02-07', '2027-03-04', 10, '10:00', true], ['handicrafts']],
        [2, 'vocational_course', 'النقش على النحاس', 200, 'per_person', null, ['النقش على النحاس', '2027-04-04', '2027-05-27', 10, '10:00', true], ['handicrafts']],
        [3, 'vocational_course', 'فن الطبخ الحلبي', 220, 'per_person', null, ['الطبخ الحلبي', '2027-06-06', '2027-07-15', 15, '11:00', true], ['food']],
    ],
    'institute.homs' => [
        [1, 'language_course', 'العربية وعلوم القرآن', 300, 'per_person', null, ['العربية لغير الناطقين بها', 'متوسط', '2027-02-14', '2027-06-03', 15, '09:00', true], ['religious']],
        [2, 'language_course', 'نحو وصرف متقدم', 320, 'per_person', null, ['العربية لغير الناطقين بها', 'متقدم', '2027-06-20', '2027-09-16', 15, '09:00', true], []],
    ],
    'carrental' => [
        [1, 'car_rental', 'كيا ريو', 30, 'per_day', null, ['Kia Rio', 'أوتوماتيك', 5, false, true, 2], []],
        [2, 'car_rental', 'هيونداي توسان', 50, 'per_day', null, ['Hyundai Tucson', 'أوتوماتيك', 5, false, true, 2], []],
        [3, 'car_rental', 'فان عائلي مع سائق', 60, 'per_day', null, ['Hyundai H1', 'عادي', 8, true, true, 1], ['family']],
    ],
    'carrental.latakia' => [
        [1, 'car_rental', 'كيا بيكانتو', 30, 'per_day', null, ['Kia Picanto', 'عادي', 4, false, true, 1], []],
        [2, 'car_rental', 'هيونداي أكسنت', 35, 'per_day', null, ['Hyundai Accent', 'أوتوماتيك', 5, false, true, 1], []],
        [3, 'car_rental', 'سيارة مع سائق', 55, 'per_day', null, ['Kia Cerato', 'أوتوماتيك', 4, true, true, null], []],
    ],
    'guide' => [
        [1, 'guided_tour', 'جولة دمشق القديمة بالعربية', 40, 'fixed', 240, ['العربية', 4, 12, 'مدخل سوق الحميدية', 'الحميدية، الأموي، قصر العظم'], ['history', 'architecture']],
        [2, 'guided_tour', 'Old Damascus بالإنكليزية', 55, 'fixed', 240, ['الإنكليزية', 4, 12, 'مدخل سوق الحميدية', 'الحميدية، الأموي، باب توما'], ['history', 'architecture']],
        [3, 'guided_tour', 'جولة الأسواق والحرف', 35, 'fixed', 180, ['الفرنسية', 3, 10, 'خان أسعد باشا', null], ['markets', 'handicrafts']],
    ],
    'guide.tartus' => [
        [1, 'guided_tour', 'مسار غابات الساحل', 45, 'fixed', 300, ['العربية', 5, 15, 'كورنيش طرطوس', 'مسار جبلي متوسط الصعوبة'], ['nature', 'hiking']],
        [2, 'guided_tour', 'جولة أرواد', 30, 'fixed', 180, ['الإنكليزية', 3, 12, 'ميناء طرطوس', 'القلعة وورش القوارب'], ['history', 'handicrafts']],
    ],
    'office' => [
        [1, 'tour_package', 'باقة دمشق ومعلولا', 70, 'per_person', null, ['دمشق، معلولا', 2, true, true, 'فطور فقط', '08:00'], ['history', 'religious']],
        [2, 'tour_package', 'باقة تدمر', 130, 'per_person', null, ['تدمر', 2, true, true, 'نصف إقامة', '06:00'], ['archaeology', 'history']],
        [3, 'tour_package', 'يوم في بصرى', 35, 'per_person', null, ['بصرى', 1, true, false, 'بدون', '07:30'], ['archaeology']],
    ],
    'office.aleppo' => [
        [1, 'tour_package', 'باقة حماة وأفاميا', 75, 'per_person', null, ['حماة، أفاميا', 2, true, true, 'فطور فقط', '07:00'], ['archaeology']],
        [2, 'tour_package', 'يوم في قلعة سمعان', 30, 'per_person', null, ['قلعة سمعان', 1, true, false, 'بدون', '08:30'], ['archaeology', 'religious']],
    ],
    'office.tartus' => [
        [1, 'tour_package', 'باقة الساحل ثلاثة أيام', 140, 'per_person', null, ['طرطوس، اللاذقية، كسب', 3, true, true, 'نصف إقامة', '08:00'], ['beaches', 'nature']],
        [2, 'tour_package', 'يوم في أرواد', 25, 'per_person', null, ['أرواد', 1, true, false, 'بدون', '09:00'], ['beaches', 'history']],
    ],
];
