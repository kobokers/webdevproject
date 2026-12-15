<?php
declare(strict_types=1);

function db(): PDO
{
    static $connection;
    if ($connection === null) {
        $production = getenv('APP_ENV') === 'production';
        $configuredUser = getenv('COFFEE_DB_USER');
        $configuredPassword = getenv('COFFEE_DB_PASSWORD');
        if ($production && (!$configuredUser || $configuredUser === 'root' || $configuredPassword === false || $configuredPassword === '')) {
            throw new RuntimeException('Production database credentials must be configured for a non-root account.');
        }
        $host = getenv('COFFEE_DB_HOST') ?: '127.0.0.1';
        $name = getenv('COFFEE_DB_NAME') ?: 'coffee_shop';
        $user = $configuredUser ?: 'root';
        $password = $configuredPassword === false ? '' : $configuredPassword;
        $connection = new PDO("mysql:host=$host;dbname=$name;charset=utf8mb4", $user, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    return $connection;
}
