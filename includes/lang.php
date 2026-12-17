<?php
/**
 * UI language support: English (en), Tagalog (tl), Bisaya/Cebuano (ceb).
 * Selected via ?lang=xx (stored in a cookie by helpers.php).
 * Falls back to English for any missing key. Detailed agronomy advice
 * text remains in English; the interface chrome is translated.
 */
function current_lang(): string {
    $l = (string)($_COOKIE['lang'] ?? 'en');
    return in_array($l, ['en', 'tl', 'ceb'], true) ? $l : 'en';
}

function t(string $key): string {
    static $dict = null;
    if ($dict === null) {
        $dict = [
            'en' => [
                'nav_home' => 'Home', 'nav_advisory' => 'Get Advisory', 'nav_saved' => 'Saved Advisories',
                'nav_tracker' => 'Growth Tracker', 'nav_prices' => 'Market Prices', 'nav_consult' => 'Consultation',
                'nav_diagnose' => 'Diagnose Crop', 'nav_calendar' => 'Planting Calendar', 'nav_library' => 'Crop Library',
                'nav_settings' => 'Settings', 'nav_notifications' => 'Notifications', 'nav_admin' => 'Admin',
                'nav_logout' => 'Logout', 'nav_login' => 'Login', 'nav_register' => 'Create Account',
                'get_started' => 'Get Started', 'continue_app' => 'Continue to App', 'how_it_works' => 'See How It Works',
                'hero_sub' => 'Smart Crop Recommendation & Advisory System',
                'hero_desc' => 'Enter your soil, season, and water conditions — CropAdvisory instantly ranks which crops fit your farm best, then guides you with fertilizer, watering, and pest advice from planting to harvest.',
                'describe_farm' => 'Describe your farm', 'farmer_name' => 'Farmer name (optional)',
                'crop_plan' => 'Crop you plan / are growing', 'growth_stage' => 'Growth stage',
                'soil_type' => 'Soil type', 'season' => 'Season', 'water_availability' => 'Water availability',
                'problem' => 'Current problem', 'farm_area' => 'Farm area (hectares)', 'get_button' => 'Get advisory & crop ranking',
                'farm_location' => 'Farm location', 'province' => 'Province', 'city' => 'City / Municipality', 'barangay' => 'Barangay',
                'records_title' => 'Saved advisories', 'search_records' => 'Search farmer or crop', 'search' => 'Search',
                'view_btn' => 'View', 'delete_btn' => 'Delete',
                'login_title' => 'Login', 'login_button' => 'Login', 'register_title' => 'Create account',
                'register_button' => 'Create my account', 'full_name' => 'Full name', 'username' => 'Username',
                'email' => 'Email', 'password' => 'Password', 'confirm_password' => 'Confirm password',
                'welcome_back' => 'Welcome back, farmer!',
                'empty_result_heading' => 'Your recommended crops will appear here',
                'skip_to_content' => 'Skip to content', 'nav_main' => 'Main navigation',
                'nav_menu' => 'Menu', 'nav_more' => 'More', 'nav_farms' => 'My Farms',
                'nav_language' => 'Language',
            ],
            'tl' => [
                'nav_home' => 'Bahay', 'nav_advisory' => 'Kumuha ng Payo', 'nav_saved' => 'Naka-save na Payo',
                'nav_tracker' => 'Tagasubay ng Paglaki', 'nav_prices' => 'Presyo sa Palengke', 'nav_consult' => 'Konsultasyon',
                'nav_diagnose' => 'Suriin ang Pananim', 'nav_calendar' => 'Kalendaryo ng Pagtatanim', 'nav_library' => 'Aklatan ng Pananim',
                'nav_settings' => 'Mga Setting', 'nav_notifications' => 'Mga Abiso', 'nav_admin' => 'Admin',
                'nav_logout' => 'Mag-logout', 'nav_login' => 'Mag-login', 'nav_register' => 'Gumawa ng Account',
                'get_started' => 'Magsimula', 'continue_app' => 'Magpatuloy sa App', 'how_it_works' => 'Tingnan ang Paraan',
                'hero_sub' => 'Sistema ng Rekomendasyon at Gabay sa Pananim',
                'hero_desc' => 'Magpasok ng iyong lupa, panahon, at tubig — agad niraranggo ng CropAdvisory kung aling pananim ang pinakaangkop sa iyong bukid, at ginagabayan ka ng payo sa pataba, pagdidilig, at peste mula pagtatanim hanggang pag-aani.',
                'describe_farm' => 'Ilarawan ang iyong bukid', 'farmer_name' => 'Pangalan ng magsasaka (opsyonal)',
                'crop_plan' => 'Pananim na balak / tinatanim', 'growth_stage' => 'Yugto ng paglaki',
                'soil_type' => 'Uri ng lupa', 'season' => 'Panahon', 'water_availability' => 'Tubig na makukuha',
                'problem' => 'Problema ngayon', 'farm_area' => 'Laki ng bukid (ektarya)', 'get_button' => 'Kumuha ng Payo at Ranggo ng Pananim',
                'farm_location' => 'Lokasyon ng bukid', 'province' => 'Probinsya', 'city' => 'Bayan / Lungsod', 'barangay' => 'Barangay',
                'records_title' => 'Mga Na-save na Payo', 'search_records' => 'Maghanap ng magsasaka o pananim', 'search' => 'Maghanap',
                'view_btn' => 'Tingnan', 'delete_btn' => 'Burahin',
                'login_title' => 'Mag-login', 'login_button' => 'Mag-login', 'register_title' => 'Gumawa ng account',
                'register_button' => 'Gumawa ng account', 'full_name' => 'Buong pangalan', 'username' => 'Username',
                'email' => 'Email', 'password' => 'Password', 'confirm_password' => 'Kumpirmahin ang password',
                'welcome_back' => 'Maligayang pagbabalik, magsasaka!',
                'empty_result_heading' => 'Ang iyong inirerekomendang pananim ay lalabas dito',
                'skip_to_content' => 'Lumaktaw sa nilalaman', 'nav_main' => 'Pangunahing nabigasyon',
                'nav_menu' => 'Menu', 'nav_more' => 'Higit pa', 'nav_farms' => 'Aking mga Bukid',
                'nav_language' => 'Wika',
            ],
            'ceb' => [
                'nav_home' => 'Balay', 'nav_advisory' => 'Pangayo og Tambag', 'nav_saved' => 'Na-save nga mga Tambag',
                'nav_tracker' => 'Tagasubay sa Pagtubo', 'nav_prices' => 'Presyo sa Merkado', 'nav_consult' => 'Konsultasyon',
                'nav_diagnose' => 'Susiha ang Tanim', 'nav_calendar' => 'Kalendaryo sa Pagtanom', 'nav_library' => 'Library sa Tanim',
                'nav_settings' => 'Mga Setting', 'nav_notifications' => 'Mga Pahibalo', 'nav_admin' => 'Admin',
                'nav_logout' => 'Mag-logout', 'nav_login' => 'Mag-login', 'nav_register' => 'Paghimo og Account',
                'get_started' => 'Pagsugod', 'continue_app' => 'Padayon sa App', 'how_it_works' => 'Tan-awa ang Paagi',
                'hero_sub' => 'Sistema sa Rekomendasyon ug Giya sa Tanim',
                'hero_desc' => 'Isulod ang imong yuta, panahon, ug tubig — gilayon ranggohon sa CropAdvisory kung unsang tanim ang haom sa imong uma, ug giyahan ka sa tambag sa abono, pagbisibis, ug peste gikan sa pagtanom hangtod sa pag-ani.',
                'describe_farm' => 'Ihulagway ang imong uma', 'farmer_name' => 'Ngalan sa mag-uuma (opsyonal)',
                'crop_plan' => 'Tanim nga plano / gitanom', 'growth_stage' => 'Yugto sa pagtubo',
                'soil_type' => 'Uri sa yuta', 'season' => 'Panahon', 'water_availability' => 'Tubig nga anaa',
                'problem' => 'Problema karon', 'farm_area' => 'Kadako sa uma (ektarya)', 'get_button' => 'Kuhaa ang Tambag ug Ranggo sa Tanim',
                'farm_location' => 'Lokasyon sa Uma', 'province' => 'Lalawigan', 'city' => 'Dakbayan / Lungsod', 'barangay' => 'Barangay',
                'records_title' => 'Na-save nga mga Tambag', 'search_records' => 'Pangitaa ang mag-uuma o tanim', 'search' => 'Pangitaa',
                'view_btn' => 'Tan-awa', 'delete_btn' => 'Tangtanga',
                'login_title' => 'Mag-login', 'login_button' => 'Mag-login', 'register_title' => 'Paghimo og account',
                'register_button' => 'Paghimo og account', 'full_name' => 'Tibuok ngalan', 'username' => 'Username',
                'email' => 'Email', 'password' => 'Password', 'confirm_password' => 'Kumpirmaha ang password',
                'welcome_back' => 'Malipayong pagbalik, mag-uuma!',
                'empty_result_heading' => 'Ang imong girekomendar nga tanim makita dinhi',
                'skip_to_content' => 'Laktawi ang sulod', 'nav_main' => 'Panguna nga nabigasyon',
                'nav_menu' => 'Menu', 'nav_more' => 'Dugang pa', 'nav_farms' => 'Akong mga Uma',
                'nav_language' => 'Pinulongan',
            ],
        ];
    }
    $lang = current_lang();
    return $dict[$lang][$key] ?? $dict['en'][$key] ?? $key;
}
