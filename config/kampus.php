<?php

return [
    'app_title' => env('KAMPUS_APP_TITLE', 'Repository Kampus'),
    'app_tagline' => env('KAMPUS_APP_TAGLINE', 'Skripsi, tesis, artikel, dan laporan penelitian sivitas akademika — terverifikasi pustakawan, bisa dikutip, dan terbuka untuk dibaca.'),
    'login_hint' => env('KAMPUS_LOGIN_HINT', 'Mahasiswa, dosen, dan pustakawan: masuk dengan akun kampus.'),
    'quick_accounts' => [
        'mahasiswa@kampus.test' => 'Mahasiswa', 'dosen@kampus.test' => 'Dosen', 'pustakawan@kampus.test' => 'Pustakawan', 'admin@kampus.test' => 'Admin',
    ],
    'developer' => [
        'name' => env('KAMPUS_DEVELOPER_NAME', 'Daman Sembiring'),
        'url' => env('KAMPUS_DEVELOPER_URL', 'https://github.com/damannsembiring23'),
    ],
    'support_contact' => env('KAMPUS_SUPPORT_CONTACT', 'Perpustakaan: (061) 456 7893'),
    'version' => env('KAMPUS_VERSION', '1.0.0'),
    'demo' => (bool) env('KAMPUS_DEMO', false),
    'max_upload_kb' => 20480,

    // Aturan repositori
    'max_similarity' => (float) env('KAMPUS_MAX_SIMILARITY', 25),
    'max_embargo_years' => (int) env('KAMPUS_MAX_EMBARGO_YEARS', 2),
    'handle_prefix' => env('KAMPUS_HANDLE_PREFIX', '123456789'),
    'campus_short' => env('KAMPUS_SHORT_NAME', 'Universitas Cendekia Nusantara'),
];
