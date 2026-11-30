<?php

return [

    'role_types' => [
        'staff' => 'Staff',
        'volunteer' => 'Volunteer',
        'student' => 'Student',
    ],

    'vacancy_statuses' => [
        'open' => 'Open',
        'closed' => 'Closed',
    ],

    'application_stages' => [
        'applied' => 'Applied',
        'screening' => 'Screening',
        'interview' => 'Interview',
        'offer' => 'Offer',
        'offer_accepted' => 'Offer accepted',
        'hired' => 'Hired',
        'rejected' => 'Rejected',
        'withdrawn' => 'Withdrawn',
    ],

    'myapes_base_url' => env('MYAPES_RECRUITMENT_BASE_URL', ''),
    'myapes_token' => env('MYAPES_RECRUITMENT_TOKEN', ''),

];
