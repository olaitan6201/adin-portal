<?php

return [
    'name'        => env('UNIVERSITY_NAME', 'ADIN Open University'),
    'short_name'  => env('UNIVERSITY_SHORT_NAME', 'ADIN'),
    'sub_name'    => env('UNIVERSITY_SUB_NAME', 'OPEN UNIVERSITY'),
    'motto'       => env('UNIVERSITY_MOTTO', 'Educate. Innovate. Inspire.'),
    'logo'        => env('UNIVERSITY_LOGO', 'images/adin-logo.png'),
    'support'     => [
        'whatsapp' => env('UNIVERSITY_SUPPORT_WHATSAPP', '2348000000000'),
        'email'    => env('UNIVERSITY_SUPPORT_EMAIL', 'admissions@adin.edu.ng'),
    ],
    'fallback_session' => env('UNIVERSITY_ACTIVE_SESSION', '2026/2027'),
];
