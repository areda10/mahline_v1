<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Generic first-login password
    |--------------------------------------------------------------------------
    |
    | Keep this secret outside the repository. Configure it through the
    | IDENTITY_GENERIC_FIRST_LOGIN_PASSWORD environment variable.
    |
    */
    'generic_first_login_password' => env('IDENTITY_GENERIC_FIRST_LOGIN_PASSWORD'),
];
