<?php
function database(): PDO
{
    static $connection = null;
    if ($connection instanceof PDO) return $connection;

    $dsn = getenv('DB_DSN') ?: 'sqlite:' . __DIR__ . '/../storage/dine-n-brew.sqlite';
    $connection = new PDO($dsn, getenv('DB_USER') ?: null, getenv('DB_PASSWORD') ?: null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    if ($connection->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
        $connection->exec('PRAGMA foreign_keys = ON');
        $connection->exec('PRAGMA busy_timeout = 5000');
        $connection->exec(file_get_contents(__DIR__ . '/../database/booking_schema.sql'));
    }

    return $connection;
}
