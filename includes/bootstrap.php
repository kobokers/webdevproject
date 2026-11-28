<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';

session_start([
    'use_strict_mode' => 1,
    'use_only_cookies' => 1,
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);

function h(string|int|null $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function post(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? $value : '';
}

function is_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

function csrf_field(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">';
}

function check_csrf(): void
{
    if (!isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], post('csrf'))) {
        http_response_code(403);
        exit('The form expired. Return to the page and try again.');
    }
}

function redirect(string $path): never
{
    header('Location: ' . $path, true, 303);
    exit;
}

function require_admin(): void
{
    $query = db()->prepare('SELECT role FROM users WHERE id = ?');
    $query->execute([$_SESSION['user_id'] ?? 0]);
    if ($query->fetchColumn() !== 'admin') {
        http_response_code(403);
        exit('Administrator access required.');
    }
}

function money(int $cents): string
{
    return sprintf('%d.%02d', intdiv($cents, 100), $cents % 100);
}

function cents(string $decimal): int
{
    [$whole, $fraction] = array_pad(explode('.', $decimal, 2), 2, '');
    return (int)$whole * 100 + (int)str_pad($fraction, 2, '0');
}
