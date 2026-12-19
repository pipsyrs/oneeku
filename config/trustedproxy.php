<?php

return [
    // Comma separated IPs/CIDRs of the reverse proxy in front of the app.
    'proxies' => env('TRUSTED_PROXIES'),
];
