<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted proxies
    |--------------------------------------------------------------------------
    |
    | Address of the server in front of the portal that ends HTTPS, or "*"
    | when nothing else can reach the portal. Without it links start with
    | http:// and the audit log shows the address of that server.
    |
    */

    'proxies' => env('TRUSTED_PROXIES'),

];
