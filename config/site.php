<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Public Website Contact Details
    |--------------------------------------------------------------------------
    |
    | Shown in the website header and footer. Change them in the .env file.
    |
    */

    'phone' => env('SITE_PHONE', '01700000000'),

    'email' => env('SITE_EMAIL', 'info@fnfeducation.com'),

    'address' => env('SITE_ADDRESS', 'Dhanmondi, Dhaka 1209, Bangladesh'),

    'office_hours' => env('SITE_OFFICE_HOURS', 'Sat – Thu, 10:00 AM – 7:00 PM'),

    /*
    |--------------------------------------------------------------------------
    | Consultation Booking
    |--------------------------------------------------------------------------
    |
    | Office hours used to build the bookable time slots. "closed_days" uses
    | ISO day numbers (1 = Monday … 5 = Friday … 7 = Sunday).
    |
    */

    'consultation' => [
        'timezone' => env('SITE_TIMEZONE', 'Asia/Dhaka'),
        'opens_at' => '10:00',
        'closes_at' => '19:00',
        'slot_minutes' => 30,
        'closed_days' => [5],
        'max_days_ahead' => 60,
    ],

];
