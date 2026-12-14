<?php

declare(strict_types=1);

return [
    /*
    |----------------------------------------------------------------------
    | SMS delivery driver
    |----------------------------------------------------------------------
    | Supported drivers:
    |
    |   log — development default. Messages are written to the application
    |         log so the sending path is exercised without a paid provider.
    |
    |   http — generic HTTP SMS gateway for production. Works with any
    |          provider reachable via POST (Twilio-style form APIs or JSON
    |          APIs such as Routee / SMSFactor — both common in Greece).
    |
    | An unknown driver fails fast at boot: expiring-membership SMS
    | reminders are revenue-relevant, so a silent misconfiguration is
    | worse than a loud deploy-time error.
    */
    'driver' => env('SMS_DRIVER', 'log'),

    'http' => [
        // Fully-qualified gateway endpoint, e.g.
        // https://api.twilio.com/2010-04-01/Accounts/{sid}/Messages.json
        'endpoint' => env('SMS_HTTP_ENDPOINT'),

        // json — body is sent as a JSON object (Routee, SMSFactor, webhooks)
        // form  — body is sent as application/x-www-form-urlencoded (Twilio)
        'format' => env('SMS_HTTP_FORMAT', 'json'),

        // JSON object string of extra headers, e.g.
        // {"Authorization":"Bearer <token>","X-Sender":"MELOS"}
        'headers' => env('SMS_HTTP_HEADERS'),

        // Payload template. The literal {to} and {message} placeholders are
        // replaced with the recipient E.164 number and the message body.
        'payload' => [
            'to' => '{to}',
            'from' => env('SMS_HTTP_FROM', 'MELOS'),
            'message' => '{message}',
        ],

        'timeout' => (int) env('SMS_HTTP_TIMEOUT', 10),
    ],
];
