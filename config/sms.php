<?php

return [

    /*
    |--------------------------------------------------------------------------
    | SMS driver
    |--------------------------------------------------------------------------
    |
    | log     — فقط در لاگ (توسعه و تست)
    | ippanel — ارسال واقعی از طریق IPPanel (docs.ippanel.com)
    |
    */

    'driver' => env('SHOP_SMS_DRIVER', 'log'),

    'ippanel' => [
        'from_number' => env('IPPANEL_FROM_NUMBER', ''),
        'login_pattern_code' => env('IPPANEL_LOGIN_PATTERN_CODE'),
        'login_pattern_param' => env('IPPANEL_LOGIN_PATTERN_PARAM', 'code'),
    ],

];
