<?php
declare(strict_types=1);

function page_start(string $title, string $root = ''): void
{
    ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($title) ?> | Coffee Shop</title>
    <link rel="stylesheet" href="<?= h($root) ?>assets/css/onyx.css">
</head>
<body>
<header>
    <nav aria-label="Main navigation">
        <strong>Coffee Shop</strong>
        <a href="<?= h($root) ?>shop/checkout.php">Checkout</a>
        <a href="<?= h($root) ?>shipping.php">Shipping</a>
        <a href="<?= h($root) ?>faq.php">FAQ</a>
        <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
            <a href="<?= h($root) ?>admin/products.php">Products</a>
        <?php endif; ?>
        <?php if (isset($_SESSION['user_id'])): ?>
            <form method="post" action="<?= h($root) ?>login.php">
                <?= csrf_field() ?>
                <button name="action" value="logout">Sign out</button>
            </form>
        <?php else: ?>
            <a href="<?= h($root) ?>login.php">Sign in</a>
        <?php endif; ?>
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
