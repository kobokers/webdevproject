<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';

$forceSecureCookie = getenv('COFFEE_FORCE_SECURE_COOKIES') === '1';
session_start([
    'use_strict_mode' => 1,
    'use_only_cookies' => 1,
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'cookie_secure' => $forceSecureCookie || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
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

function remember_cookie_options(int $expires): array
{
    $sessionCookie = session_get_cookie_params();
    return [
        'expires' => $expires,
        'path' => $sessionCookie['path'] ?: '/',
        'domain' => $sessionCookie['domain'],
        'secure' => $sessionCookie['secure'],
        'httponly' => true,
        'samesite' => 'Lax',
    ];
}

function remember_clear_cookie(): void
{
    setcookie('coffee_remember', '', remember_cookie_options(time() - 3600));
    unset($_COOKIE['coffee_remember']);
}

function remember_revoke_current(): void
{
    $value = $_COOKIE['coffee_remember'] ?? '';
    if (is_string($value) && preg_match('/\\A([a-f0-9]{24})\\.[a-f0-9]{64}\\z/D', $value, $match)) {
        $query = db()->prepare('DELETE FROM user_remember_tokens WHERE selector = ?');
        $query->execute([$match[1]]);
    }
    remember_clear_cookie();
}

function remember_issue(int $userId): void
{
    $selector = bin2hex(random_bytes(12));
    $validator = bin2hex(random_bytes(32));
    $expires = time() + 30 * 24 * 60 * 60;
    $query = db()->prepare('INSERT INTO user_remember_tokens (selector, user_id, token_hash, expires_at) VALUES (?, ?, ?, ?)');
    $query->execute([$selector, $userId, hash('sha256', $validator), gmdate('Y-m-d H:i:s', $expires)]);
    setcookie('coffee_remember', $selector . '.' . $validator, remember_cookie_options($expires));
}

function restore_remembered_session(): void
{
    if (isset($_SESSION['user_id'])) {
        return;
    }
    $value = $_COOKIE['coffee_remember'] ?? '';
    if (!is_string($value) || !preg_match('/\\A([a-f0-9]{24})\\.([a-f0-9]{64})\\z/D', $value, $match)) {
        if ($value !== '') {
            remember_clear_cookie();
        }
        return;
    }

    $query = db()->prepare('SELECT t.user_id, t.token_hash, t.expires_at, u.role FROM user_remember_tokens t JOIN users u ON u.id = t.user_id WHERE t.selector = ? AND t.expires_at > UTC_TIMESTAMP()');
    $query->execute([$match[1]]);
    $token = $query->fetch();
    if (!$token || !hash_equals($token['token_hash'], hash('sha256', $match[2]))) {
        remember_clear_cookie();
        return;
    }

    session_regenerate_id(true);
    unset($_SESSION['csrf'], $_SESSION['order_receipt']);
    $_SESSION['user_id'] = (int)$token['user_id'];
    $_SESSION['role'] = $token['role'];

    $validator = bin2hex(random_bytes(32));
    $rotate = db()->prepare('UPDATE user_remember_tokens SET token_hash = ? WHERE selector = ? AND token_hash = ?');
    $rotate->execute([hash('sha256', $validator), $match[1], $token['token_hash']]);
    if ($rotate->rowCount() !== 1) {
        unset($_SESSION['user_id'], $_SESSION['role']);
        remember_clear_cookie();
        return;
    }
    $expires = strtotime($token['expires_at'] . ' UTC');
    setcookie('coffee_remember', $match[1] . '.' . $validator, remember_cookie_options($expires));
}

restore_remembered_session();
