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

    // Đăng nhập bằng Google (Laravel Socialite)
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI', rtrim((string) env('APP_URL', 'http://127.0.0.1:8000'), '/') . '/Account/GoogleCallback'),
    ],

    // Cổng thanh toán VNPay (Sandbox / Production)
    'vnpay' => [
        'tmn_code' => env('VNPAY_TMN_CODE'),
        'hash_secret' => env('VNPAY_HASH_SECRET'),
        'url' => env('VNPAY_URL', 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html'),
        'return_url' => env('VNPAY_RETURN_URL', rtrim((string) env('APP_URL', 'http://127.0.0.1:8000'), '/') . '/Payment/VnpayReturn'),
    ],

    // Chuyển khoản nhanh VietQR
    'vietqr' => [
        'bank_id' => env('VIETQR_BANK_ID'),
        'account_no' => env('VIETQR_ACCOUNT_NO'),
        'account_name' => env('VIETQR_ACCOUNT_NAME', 'FASHIONSTORE'),
        'template' => env('VIETQR_TEMPLATE', 'compact2'),
    ],

    // Trợ lý mua sắm (ai-service)
    'ai' => [
        'url' => rtrim((string) env('AI_SERVICE_URL', 'http://127.0.0.1:8100'), '/'),
        'secret' => env('AI_INTERNAL_SECRET'),
        'daily_limit' => (int) env('AI_DAILY_LIMIT', 400),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
