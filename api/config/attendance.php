<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Rotating Entry QR Tokens
    |--------------------------------------------------------------------------
    |
    | The member portal shows a short-lived signed QR token instead of a
    | permanent one, so photos or screenshots of a member's screen stop
    | working within minutes (anti pass-back / anti photo-sharing). The
    | door accepts only this token. Printed cards and member ids do not
    | check anyone in.
    |
    | qr_token_ttl  — lifetime of a portal QR token in seconds.
    | qr_secret     — HMAC secret; falls back to APP_KEY when unset.
    |
    */

    'qr_token_ttl' => (int) env('QR_TOKEN_TTL', 120),

    'qr_secret' => env('QR_TOKEN_SECRET'),

];
