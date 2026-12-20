<?php

return [
    'routes' => [
        'enabled' => env('ZKTECO_ADMS_ROUTES_ENABLED', true),
        'middleware' => ['web'],
    ],

    // Encoding assumed for device text that is not valid UTF-8, such as user names.
    'fallback_encoding' => env('ZKTECO_ADMS_FALLBACK_ENCODING', 'GB18030'),
];
