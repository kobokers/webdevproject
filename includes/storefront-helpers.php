<?php
declare(strict_types=1);

/*
 * Helpers shared by index.php (Home) and deals.php (Deals / Catalog).
 * Load AFTER includes/bootstrap.php (needs db() and the session).
 */

/** Price formatted in Malaysian Ringgit, e.g. "RM 36.00". */
function sf_money(string|float|int|null $amount): string
{
    return 'RM ' . number_format((float)$amount, 2);
}

/** Shortens long text for a card subtitle. */
function sf_excerpt(string $text, int $max = 45): string
{
    return mb_strimwidth(trim($text), 0, $max, '…', 'UTF-8');
}

/**
 * Extracts "Light roast", "Medium roast", or "Dark roast" from product text.
 * Returns '' when none matches (for example brewing gear).
 */
function sf_roast_label(string $text): string
{
    $text = strtolower($text);
    foreach (['light', 'medium', 'dark'] as $roast) {
        if (str_contains($text, $roast . ' roast')) {
            return ucfirst($roast) . ' roast';
        }
    }
    return '';
}

/** Stock availability label ("In stock" / "Low stock" / "Out of stock"). */
function sf_stock_label(int $stock): string
{
    if ($stock <= 0) {
        return 'Out of stock';
    }
    return $stock <= 5 ? 'Low stock' : 'In stock';
}

/**
 * Returns a safe relative project or uploaded image path if the file exists,
 * or '' so the card renders its placeholder box cleanly.
 */
function sf_image(?string $path): string
{
    $path = ltrim(trim((string)$path), '/');
    if ($path === '' || str_contains($path, '..')
        || !preg_match('~^(?:assets/images/[A-Za-z0-9_./-]+|uploads/products/[a-f0-9]{32}\.(?:jpg|png|webp))$~iD', $path)) {
        return '';
    }
    return is_file(dirname(__DIR__) . '/' . $path) ? $path : '';
}

/**
 * Adds ONE unit of an active, in-stock product to $_SESSION['cart'],
 * enforcing quantities 1-99 and at most 100 distinct items.
 * Returns [bool $added, string $message].
 */
function sf_cart_add(string $rawProductId): array
{
    $productId = filter_var($rawProductId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($productId === false) {
        return [false, 'Invalid product selected.'];
    }

    $query = db()->prepare('SELECT id, name, stock FROM products WHERE id = ? AND is_active = TRUE');
    $query->execute([$productId]);
    $product = $query->fetch();
    if (!$product) {
        return [false, 'This product is no longer available.'];
    }
    if ((int)$product['stock'] <= 0) {
        return [false, $product['name'] . ' is out of stock.'];
    }

    $cart = $_SESSION['cart'] ?? [];
    if (!is_array($cart)) {
        $cart = [];
    }
    $current = (int)($cart[$productId] ?? 0);
    if ($current >= min((int)$product['stock'], 99)) {
        return [false, 'You already have the maximum available quantity of ' . $product['name'] . '.'];
    }
    if ($current === 0 && count($cart) >= 100) {
        return [false, 'Your cart can hold at most 100 different products.'];
    }

    $cart[$productId] = $current + 1;
    $_SESSION['cart'] = $cart;
    return [true, 'Added "' . $product['name'] . '" to your cart.'];
}
