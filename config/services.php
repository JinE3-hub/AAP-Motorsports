<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    // Off while the fee payment is being confirmed: the Day License is issued as soon as the mobile is verified.
    'motorsports' => [
        'payment_enabled' => (bool) env('MOTORSPORTS_PAYMENT_ENABLED', false),
        // Shared with Mobility X: it signs the short-lived ID photo links the CMS shows staff.
        'media_key' => env('MOTORSPORTS_MEDIA_KEY', ''),
        // Signs the back of every Day License; keep in step with Mobility X.
        'chairman_name' => env('MOTORSPORTS_CHAIRMAN_NAME', 'Jose Armando L. Eduque'),
        'chairman_title' => env('MOTORSPORTS_CHAIRMAN_TITLE', 'Chairman, Motorsports Committee'),
    ],

    // SMS for the applicant's mobile OTP; the same PromoTexter account as the Member Portal.
    // Off by default: nothing is sent, and in local the code shows on the page instead.
    'promotexter' => [
        'enabled' => (bool) env('PROMOTEXTER_ENABLED', false),
        'api_key' => env('PROMOTEXTER_API_KEY'),
        'api_secret' => env('PROMOTEXTER_API_SECRET'),
        'sender_id' => env('PROMOTEXTER_SENDER_ID', 'AAP OTP'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
