<?php

return [
    'api_token' => env('VENDUS_API_TOKEN', ''),
    'base_url' => env('VENDUS_API_BASE', 'https://api.vendus.pt'),
    // header type: 'bearer' or 'x-token' depending on Vendus docs
    'auth_type' => env('VENDUS_AUTH_TYPE', 'bearer'),
];
