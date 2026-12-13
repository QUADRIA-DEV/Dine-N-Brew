<?php

declare(strict_types=1);

function database(): PDO
{
    static $connection = null;

    if ($connection instanceof PDO) {
        return $connection;
    }

    $envFile = dirname(__DIR__) . '/.env';

    if (is_file($envFile)) {
        $settings = parse_ini_file(
            $envFile,
            false,
            INI_SCANNER_RAW
        );

        if ($settings === false) {
            throw new RuntimeException(
                'Unable to read database configuration.'
            );
        }

        foreach ($settings as $key => $value) {
            if (getenv($key) === false) {
                putenv($key . '=' . $value);
            }
        }
    }

    $host = getenv('DB_HOST') ?: '127.0.0.1';
    $port = getenv('DB_PORT') ?: '5432';
    $name = getenv('DB_NAME') ?: 'dine_n_brew';

    $username = getenv('DB_USER');
    $password = getenv('DB_PASSWORD');

    if (
        $username === false ||
        $username === '' ||
        $password === false ||
        $password === ''
    ) {
        throw new RuntimeException(
            'Database credentials are not configured.'
        );
    }

    if (!ctype_digit($port) ||
        (int) $port < 1 ||
        (int) $port > 65535) {
        throw new RuntimeException(
            'Invalid PostgreSQL port.'
        );
    }

    $dsn = sprintf(
        'pgsql:host=%s;port=%s;dbname=%s',
        $host,
        $port,
        $name
    );

    try {
        $connection = new PDO(
            $dsn,
            $username,
            $password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_TIMEOUT => 5,
            ]
        );

        return $connection;

    } catch (PDOException $exception) {
        error_log(
            'Dine N Brew database connection failed: ' .
            $exception->getMessage()
        );

        throw new RuntimeException(
            'Unable to connect to the database.',
            0,
            $exception
        );
    }
}
function adminDatabase(): PDO
{
    static $adminConnection = null;

    if ($adminConnection instanceof PDO) {
        return $adminConnection;
    }

    $envFile = dirname(__DIR__) . '/.env';

    if (is_file($envFile)) {
        $settings = parse_ini_file($envFile, false, INI_SCANNER_RAW);

        if ($settings === false) {
            throw new RuntimeException('Unable to read database configuration.');
        }

        foreach ($settings as $key => $value) {
            if (getenv($key) === false) {
                putenv($key . '=' . $value);
            }
        }
    }

    $host = getenv('DB_HOST') ?: '127.0.0.1';
    $port = getenv('DB_PORT') ?: '5432';
    $name = getenv('DB_NAME') ?: 'dine_n_brew';
    $username = getenv('DB_ADMIN_USER');
    $password = getenv('DB_ADMIN_PASSWORD');

    if (!$username || !$password) {
        throw new RuntimeException('Admin database credentials are not configured.');
    }

    if (!ctype_digit($port) || (int) $port < 1 || (int) $port > 65535) {
        throw new RuntimeException('Invalid PostgreSQL port.');
    }

    $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', $host, $port, $name);

    try {
        $adminConnection = new PDO(
            $dsn,
            $username,
            $password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_TIMEOUT => 5,
            ]
        );

        return $adminConnection;
    } catch (PDOException $exception) {
        error_log('Dine N Brew admin database connection failed.');
        throw new RuntimeException(
            'Unable to connect to the admin database.',
            0,
            $exception
        );
    }
}