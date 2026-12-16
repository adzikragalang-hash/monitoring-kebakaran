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
   'firms' => [
    'map_key' => env('FIRMS_MAP_KEY'),
    'sources' => explode(',', env('FIRMS_SOURCES', 'VIIRS_SNPP_NRT,VIIRS_NOAA20_NRT,VIIRS_NOAA21_NRT,MODIS_NRT')),
    'area'    => env('FIRMS_AREA', '104.5,-8.8,109.1,-5.0'),
    'dedupe'  => filter_var(env('FIRMS_DEDUPE', true), FILTER_VALIDATE_BOOLEAN),
    'high_frp_threshold_mw' => (float) env('FIRMS_HIGH_FRP_THRESHOLD_MW', 10),
],
'telegram' => [
    'bot_token' => env('TELEGRAM_BOT_TOKEN'),
    'chat_id'   => env('TELEGRAM_CHAT_ID'),
],
'himawari' => [
    'ftp_host' => env('HIMAWARI_FTP_HOST', 'ftp.ptree.jaxa.jp'),
    'ftp_user' => env('HIMAWARI_FTP_USER'),
    'ftp_password' => env('HIMAWARI_FTP_PASSWORD'),
    'product_path' => env('HIMAWARI_L2_WLF_PATH', 'pub/himawari/L2/WLF/010'),
    'curl_binary' => env('HIMAWARI_CURL_BINARY', PHP_OS_FAMILY === 'Windows' ? 'curl.exe' : 'curl'),
    'lookback_hours' => (int) env('HIMAWARI_LOOKBACK_HOURS', 48),
    'high_frp_threshold_mw' => (float) env('HIMAWARI_HIGH_FRP_THRESHOLD_MW', 10),
],

];
