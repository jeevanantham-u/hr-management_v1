<?php

/**
 * Application Configuration
 */

return [
    'name' => 'HR Management System',
    'version' => '1.0.0',
    'env' => getenv('APP_ENV') ?: 'development',
    'debug' => getenv('APP_DEBUG') ?: false,

    'timezone' => 'Asia/Kolkata',

    'url' => getenv('APP_URL') ?: 'http://localhost',

    'api' => [
        'version' => 'v1',
        'prefix' => '/api'
    ],

    'jwt' => [
        'secret' => getenv('JWT_SECRET') ?: 'your-secret-key',
        'expiration' => 7 * 24 * 60 * 60, // 7 days
    ],

    'pagination' => [
        'per_page' => 15
    ]
];
