<?php

declare(strict_types=1);

return [
    'minimum_age' => 16,
    'terms_version' => env('TERMS_VERSION'),
    'privacy_version' => env('PRIVACY_VERSION'),
    'frontend_url' => env('FRONTEND_URL'),
    'reserved' => explode(' ', 'admin api settings login register feed messages notifications support help ilink security auth me logout profile accounts privacy terms search rooms posts media storage password forgot-password reset-password up about'),
];
