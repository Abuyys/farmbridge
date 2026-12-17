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

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'pihps' => [
        'endpoint' => env('BI_PIHPS_ENDPOINT', 'https://www.bi.go.id/hargapangan/WebSite/TabelHarga/GetGridDataDaerah'),
        'referer' => env('BI_PIHPS_REFERER', 'https://www.bi.go.id/hargapangan'),
        'timeout' => (int) env('BI_PIHPS_TIMEOUT', 10),
        'auto_sync' => filter_var(env('BI_PIHPS_AUTO_SYNC', true), FILTER_VALIDATE_BOOLEAN),
        'sync_token' => env('PIHPS_SYNC_TOKEN'),
        'push_url' => env('PIHPS_PUSH_URL'),
    ],

    'qris' => [
        'base_payload' => env(
            'QRIS_BASE_PAYLOAD',
            '00020101021126610014COM.GO-JEK.WWW01189360091430417092380210G0417092380303UMI51440014ID.CO.QRIS.WWW0215ID10264958603910303UMI5204792953033605802ID5925ANDIKA NUR HIDAYAT, Hibur6013JAKARTA TIMUR61051311062070703A016304213F'
        ),
        'merchant_name' => env('QRIS_MERCHANT_NAME', 'ANDIKA NUR HIDAYAT, Hibur'),
        'nmid' => env('QRIS_NMID', 'ID1026495860391'),
    ],

];
