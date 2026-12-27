<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Automatic Deployment
    |--------------------------------------------------------------------------
    |
    | GitHub signs its webhook with the secret. Without one the webhook stays
    | closed. The branch is the one that goes live. Composer is found by
    | itself on most servers, so its path can usually be left empty.
    |
    */

    'webhook_secret' => env('DEPLOY_WEBHOOK_SECRET'),

    'branch' => env('DEPLOY_BRANCH', 'main'),

    'composer' => env('DEPLOY_COMPOSER'),

    /*
    |--------------------------------------------------------------------------
    | Telegram
    |--------------------------------------------------------------------------
    |
    | The bot that tells how each deployment went. Deployments also work
    | without it.
    |
    */

    'telegram' => [
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        'chat_id' => env('TELEGRAM_CHAT_ID'),
    ],

];
