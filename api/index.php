<?php

declare(strict_types=1);

// Ensure writable temporary storage directories exist on Vercel's read-only filesystem
foreach ([
    '/tmp/views',
    '/tmp/storage/app/public',
    '/tmp/storage/framework/cache/data',
    '/tmp/storage/framework/sessions',
    '/tmp/storage/framework/views',
    '/tmp/storage/logs',
] as $dir) {
    if (! is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
}

// Copy bundled demo SQLite database into writable /tmp on cold start
$dbConnection = $_ENV['DB_CONNECTION'] ?? $_SERVER['DB_CONNECTION'] ?? getenv('DB_CONNECTION') ?: 'sqlite';
$dbDatabase = $_ENV['DB_DATABASE'] ?? $_SERVER['DB_DATABASE'] ?? getenv('DB_DATABASE') ?: '/tmp/database.sqlite';

if ($dbConnection === 'sqlite' && str_starts_with((string) $dbDatabase, '/tmp/') && ! file_exists((string) $dbDatabase)) {
    $bundledSqlite = file_exists(__DIR__.'/../database/demo.sqlite')
        ? __DIR__.'/../database/demo.sqlite'
        : __DIR__.'/../database/database.sqlite';
    if (file_exists($bundledSqlite)) {
        @copy($bundledSqlite, (string) $dbDatabase);
    } else {
        @touch((string) $dbDatabase);
    }
}

// Forward Vercel requests to Laravel's standard front controller
require __DIR__.'/../public/index.php';
