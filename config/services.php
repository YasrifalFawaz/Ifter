<?php

$browser = 'google-chrome';
if (PHP_OS_FAMILY === 'Windows') {
    $browser = 'C:/Program Files/Google/Chrome/Application/chrome.exe';
    $edge = 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';
    if (! is_file($browser) && is_file($edge)) {
        $browser = $edge;
    }
}

return [
    'presensi' => [
        'chrome' => env('CHROME_PATH', $browser),
        'binary' => env('PDFTOTEXT_PATH', is_file('C:/laragon/bin/git/mingw64/bin/pdftotext.exe') ? 'C:/laragon/bin/git/mingw64/bin/pdftotext.exe' : 'pdftotext'),
    ],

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

];
