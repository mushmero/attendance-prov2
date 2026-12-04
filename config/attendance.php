<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Default Clock-In Time Limit (24-hour HH:MM:SS)
    |--------------------------------------------------------------------------
    |
    | Used as fallback when the `clock_in_time_limit` row in module_appsetting
    | is missing or empty.
    |
    */
    'clock_in_time_limit' => env('CLOCK_IN_TIME_LIMIT', '10:00:00'),

    /*
    |--------------------------------------------------------------------------
    | Supported Clock Methods
    |--------------------------------------------------------------------------
    */
    'clock_methods' => [
        'kiosk',
        'thumbprint',
        'face',
        'nfc_card',
        'apple_nfc',
        'android_nfc',
        'mobile_app',
    ],

    /*
    |--------------------------------------------------------------------------
    | First-Run Setup Middleware Enforcement in Tests
    |--------------------------------------------------------------------------
    |
    | Must remain false by default (never call app()->runningUnitTests() in
    | config files for config:cache safety). SetupWizardTest toggles this to
    | true at runtime to verify first-run setup redirects and locks.
    |
    */
    'enforce_setup_in_tests' => false,
];
