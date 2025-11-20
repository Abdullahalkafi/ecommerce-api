<?php
return [
    'secret' => env('JWT_SECRET', 'base64:k3QqVf+ccc5PbZQ8f4rPbWfbn3w1M4NxjmnNgjifFrQ='),
    'ttl' => env('JWT_TTL', 15), // minutes
    'refresh_ttl' => env('JWT_REFRESH_TTL', 10080), // minutes (7 days)
];