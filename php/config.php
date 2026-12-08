<?php
declare(strict_types=1);

return [
    'driver' => strtolower(getenv('DB_DRIVER') ?: 'sqlite'),
    'sqlite_path' => getenv('DATABASE_PATH') ?: dirname(__DIR__) . DIRECTORY_SEPARATOR . 'materials.db',
    'mysql' => [
        'host' => getenv('DB_HOST') ?: 'localhost',
        'port' => getenv('DB_PORT') ?: '3306',
        'database' => getenv('DB_NAME') ?: '',
        'username' => getenv('DB_USER') ?: '',
        'password' => getenv('DB_PASSWORD') ?: '',
        'charset' => getenv('DB_CHARSET') ?: 'utf8mb4',
    ],
];
