<?php

return [
    'base_url' => rtrim(env('SPMB_API_URL', 'https://alulumterpadu.sch.id'), '/'),
    'token' => env('SPMB_API_TOKEN', ''),
    'timeout' => 15,
];
