<?php

return [

    // Proxies whose X-Forwarded-* headers we believe, so links use https and login
    // limits count real visitors. Laravel's TrustProxies middleware reads this.
    'proxies' => env('TRUSTED_PROXIES'),

];
