<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'virtual_booking' => [
        'url' => env('VIRTUAL_BOOKING_URL', 'http://127.0.0.1:8001'),
        'timeout' => (int) env('BOOKING_TIMEOUT', 10),
    ],

    'booking' => [
        'allow_private_hosts' => (bool) env('BOOKING_ALLOW_PRIVATE_HOSTS', env('APP_ENV', 'production') === 'local'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    /*
    | Road routing for trip plans. The public demo server is for development and demos only;
    | self-host OSRM with a Syria extract for production (see README).
    */
    'osrm' => [
        'url' => env('OSRM_URL', 'https://router.project-osrm.org'),
        'timeout' => (int) env('OSRM_TIMEOUT', 3),
    ],

    /*
    | Place-name search for the map pickers. The public Nominatim server allows about one request per second
    | and needs an identifying User-Agent; self-host or use a provider for production (see README).
    */
    'nominatim' => [
        'url' => env('NOMINATIM_URL', 'https://nominatim.openstreetmap.org'),
        'user_agent' => env('NOMINATIM_USER_AGENT', 'SmartJourney/1.0'),
        'timeout' => (int) env('NOMINATIM_TIMEOUT', 3),
    ],

];
