<?php

return [
    'default_image' => env('SHARE_DEFAULT_IMAGE', ''),
    'public_origin' => env('SHARE_PUBLIC_ORIGIN', 'https://condaolife.com'),
    'quality' => 82,
    'allowed_hosts' => array_values(array_filter(array_map('trim', explode(',', (string) env('SHARE_ALLOWED_HOSTS', ''))))),
];
