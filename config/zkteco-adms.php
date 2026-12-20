<?php

return [
    'routes' => [
        'enabled' => env('ZKTECO_ADMS_ROUTES_ENABLED', true),
        // Device endpoints (/iclock/*). Devices cannot log in, so do not add auth here.
        'middleware' => ['web'],
        // Admin page (/zk-devices).
        'admin_middleware' => ['web', 'auth'],
    ],

    // Minutes without contact before a device is marked offline. Devices normally poll every 30 seconds.
    'offline_after_minutes' => env('ZKTECO_ADMS_OFFLINE_AFTER_MINUTES', 5),

    // Encoding assumed for device text that is not valid UTF-8, such as user names.
    'fallback_encoding' => env('ZKTECO_ADMS_FALLBACK_ENCODING', 'GB18030'),
];
