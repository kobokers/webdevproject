<?php
declare(strict_types=1);

require __DIR__ . '/../includes/db.php';

$connection = db();
$requiredTables = ['users', 'products', 'orders', 'order_items', 'contact_messages'];
$tables = $connection->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
$missingTables = array_values(array_diff($requiredTables, $tables));

if ($missingTables !== []) {
    fwrite(STDERR, 'Missing database tables: ' . implode(', ', $missingTables) . PHP_EOL);
    exit(1);
}

$productCount = (int)$connection->query('SELECT COUNT(*) FROM products')->fetchColumn();
$featuredCount = (int)$connection->query(
    'SELECT COUNT(*) FROM products WHERE is_active = TRUE AND is_featured = TRUE'
)->fetchColumn();

if ($productCount !== 9 || $featuredCount !== 4) {
    fwrite(STDERR, sprintf(
        'Unexpected seed data: found %d products and %d featured products; expected 9 and 4.' . PHP_EOL,
        $productCount,
        $featuredCount
    ));
    exit(1);
}

echo sprintf(
    'Database smoke check passed: %d required tables, %d products, %d featured products.' . PHP_EOL,
    count($requiredTables),
    $productCount,
    $featuredCount
);
