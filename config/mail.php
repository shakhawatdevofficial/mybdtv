<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Mailer
    |--------------------------------------------------------------------------
    |
    | All email goes through the SMTP account that an admin saves on the Mail
    | Settings page. Nothing here is read from the .env file. The "database"
    | transport is registered in the AppServiceProvider.
    |
    */

    'default' => 'database',

    'mailers' => [

        'database' => [
            'transport' => 'database',
        ],

        'array' => [
            'transport' => 'array',
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Campaign Speed
    |--------------------------------------------------------------------------
    |
    | Promotional email is spread out at this pace, so the mail server does not
    | refuse it. Raise it only when the mail provider allows more.
    |
    */

    'campaign_emails_per_minute' => 30,

];
