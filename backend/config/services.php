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

    'prices' => [
        'relay_url' => env('RELAY_URL'),
        'relay_secret' => env('RELAY_SECRET'),
        'metalpriceapi_key' => env('METALPRICEAPI_KEY'),
        'goldapi_key' => env('GOLDAPI_KEY'),
        'nerkh_token' => env('NERKH_API_TOKEN'),
        'nerkh_base_url' => env('NERKH_BASE_URL', 'https://api.nerkh.io'),
    ],

    // SMS: log (local), kavenegar or melipayamak. Template ids come from the provider's panel.
    'sms' => [
        'driver' => env('SMS_DRIVER', 'log'),
        'admin_mobiles' => env('SMS_ADMIN_MOBILES', ''),
        'kavenegar' => [
            'key' => env('KAVENEGAR_KEY'),
            'templates' => [
                'otp' => env('KAVENEGAR_TPL_OTP', 'ayar-otp'),
                'order_paid' => env('KAVENEGAR_TPL_ORDER_PAID', 'ayar-order-paid'),
                'admin_new_order' => env('KAVENEGAR_TPL_ADMIN_ORDER', 'ayar-admin-order'),
                'price_alert' => env('KAVENEGAR_TPL_PRICE_ALERT', 'ayar-price-alert'),
                'admin_sell_request' => env('KAVENEGAR_TPL_ADMIN_SELL', 'ayar-admin-sell'),
            ],
        ],
        'melipayamak' => [
            'key' => env('MELIPAYAMAK_KEY'),
            'templates' => [
                'otp' => env('MELIPAYAMAK_BODY_OTP'),
                'order_paid' => env('MELIPAYAMAK_BODY_ORDER_PAID'),
                'admin_new_order' => env('MELIPAYAMAK_BODY_ADMIN_ORDER'),
                'price_alert' => env('MELIPAYAMAK_BODY_PRICE_ALERT'),
                'admin_sell_request' => env('MELIPAYAMAK_BODY_ADMIN_SELL'),
            ],
        ],
    ],

];
