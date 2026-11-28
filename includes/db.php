<?php
declare(strict_types=1);

function db(): PDO
{
    static $connection;
    if ($connection === null) {
        $host = getenv('COFFEE_DB_HOST') ?: '127.0.0.1';
        $name = getenv('COFFEE_DB_NAME') ?: 'coffee_shop';
        $user = getenv('COFFEE_DB_USER') ?: 'root';
        $password = getenv('COFFEE_DB_PASSWORD') ?: '';
        $connection = new PDO("mysql:host=$host;dbname=$name;charset=utf8mb4", $user, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    return $connection;
}
