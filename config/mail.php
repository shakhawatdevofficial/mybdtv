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

];
