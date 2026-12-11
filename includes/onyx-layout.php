<?php
declare(strict_types=1);

function page_start(string $title, string $root = ''): void
{
    $cartCount = 0;
    if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
        foreach ($_SESSION['cart'] as $qty) {
            $cartCount += max(0, (int)$qty);
        }
    }

    $currentScript = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $pageClass = match ($currentScript) {
        'login.php' => 'akmal-account-page',
        'products.php' => 'akmal-admin-page',
        'checkout.php' => 'akmal-checkout-page',
        default => '',
    };
    $cartHref = is_file(__DIR__ . '/../shop/cart.php')
        ? $root . 'shop/cart.php'
        : $root . 'shop/checkout.php';
    ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($title) ?> | Coffee / Co.</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= h($root) ?>assets/css/onyx.css">
    <link rel="stylesheet" href="<?= h($root) ?>assets/css/storefront.css">
    <?php if ($pageClass !== ''): ?><link rel="stylesheet" href="<?= h($root) ?>assets/css/akmal-portal.css"><?php endif; ?>
</head>
<body<?= $pageClass !== '' ? ' class="' . h($pageClass) . '"' : '' ?>>
<header class="sf-header">
    <nav class="sf-nav" aria-label="Main navigation">
        <a href="<?= h($root) ?>index.php" class="sf-brand">COFFEE / CO.</a>

        <div class="sf-nav-center">
            <a href="<?= h($root) ?>index.php" class="sf-nav-link<?= $currentScript === 'index.php' ? ' is-active' : '' ?>">Home</a>
            <a href="<?= h($root) ?>deals.php" class="sf-nav-link<?= $currentScript === 'deals.php' ? ' is-active' : '' ?>">Shop</a>
            <a href="<?= h($root) ?>index.php#brew-guides" class="sf-nav-link">Brew Guides</a>
            <a href="<?= h($root) ?>index.php#our-story" class="sf-nav-link">Our Story</a>
            <a href="<?= h($root) ?>index.php#locations-contact" class="sf-nav-link">Locations &amp; Contact</a>
            <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                <a href="<?= h($root) ?>admin/products.php" class="sf-nav-link">Products</a>
            <?php endif; ?>
        </div>

        <div class="sf-nav-right">
            <a href="<?= h($root) ?>deals.php" class="sf-nav-link">&#128269; Search</a>
            <a href="<?= h($root) ?>login.php" class="sf-nav-link">Account / Login</a>
            <?php if (isset($_SESSION['user_id'])): ?>
                <form method="post" action="<?= h($root) ?>login.php" class="sf-nav-logout">
                    <?= csrf_field() ?>
                    <button type="submit" name="action" value="logout" class="sf-nav-btn-text">Sign out</button>
                </form>
            <?php endif; ?>
            <a href="<?= h($cartHref) ?>" class="sf-cart-pill">Cart (<?= $cartCount ?>)</a>
        </div>
    </nav>
</header>
<main>
    <h1><?= h($title) ?></h1>
    <?php
}

function page_end(): void
{
    echo '</main></body></html>';
}
