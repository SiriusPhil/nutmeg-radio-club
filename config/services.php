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

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // QRZ.com XML Logbook Data (paid subscription). Leave blank to skip QRZ.
    'qrz' => [
        'username' => env('QRZ_USERNAME'),
        'password' => env('QRZ_PASSWORD'),
        'agent' => env('QRZ_AGENT', 'GBARC-ControlPanel/1.0'),
        'url' => env('QRZ_URL', 'https://xmldata.qrz.com/xml/current/'),
    ],

    // callook.info: free FCC (US only) lookups, no key needed.
    'callook' => [
        'url' => env('CALLOOK_URL', 'https://callook.info'),
    ],

];
