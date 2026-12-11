<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/site-layout.php';

if (!isset($_SESSION['user_id'])) {
    redirect('../login.php?mode=login&next=orders');
}

$connection = db();
$query = $connection->prepare(
    'SELECT id, recipient, pickup_phone, shipping_address, total, status, created_at
     FROM orders WHERE user_id = ? ORDER BY created_at DESC, id DESC'
);
$query->execute([$_SESSION['user_id']]);
$orders = $query->fetchAll();

$itemsByOrder = [];
if ($orders) {
    $orderIds = array_map(static fn(array $order): int => (int)$order['id'], $orders);
    $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
    $itemsQuery = $connection->prepare(
        "SELECT order_id, product_name, unit_price, quantity FROM order_items
         WHERE order_id IN ($placeholders) ORDER BY id"
    );
    $itemsQuery->execute($orderIds);
    foreach ($itemsQuery->fetchAll() as $item) {
        $itemsByOrder[(int)$item['order_id']][] = $item;
    }
}

$statusLabels = [
    'pending' => 'Received',
    'processing' => 'Being prepared',
    'shipped' => 'Ready for pickup',
    'delivered' => 'Collected',
    'cancelled' => 'Cancelled',
];

page_start('My orders', '../');
?>
<section class="sf-wrap portal-my-orders">
    <p class="portal-orders-intro">Check the latest status and details for your café pickup orders.</p>
    <?php if (!$orders): ?>
        <div class="portal-orders-empty">
            <h2>No orders yet</h2>
            <p>Your coffee orders will appear here after checkout.</p>
            <a class="sf-btn sf-btn-dark" href="../deals.php">Browse the menu <span aria-hidden="true">→</span></a>
        </div>
    <?php else: ?>
        <div class="portal-order-list">
            <?php foreach ($orders as $order): ?>
                <?php $status = (string)$order['status']; ?>
                <article class="portal-order-card">
                    <header class="portal-order-card-header">
                        <div><p class="portal-eyebrow">ORDER #<?= h($order['id']) ?></p><h2><?= h(date('j M Y, g:i a', strtotime((string)$order['created_at']))) ?></h2></div>
                        <span class="portal-order-status status-<?= h($status) ?>"><?= h($statusLabels[$status] ?? ucfirst($status)) ?></span>
                    </header>
                    <ul class="portal-my-order-items">
                        <?php foreach ($itemsByOrder[(int)$order['id']] ?? [] as $item): ?>
                            <li><span><?= h($item['product_name']) ?><small>Qty <?= h($item['quantity']) ?></small></span><span>RM <?= h(number_format((float)$item['unit_price'] * (int)$item['quantity'], 2)) ?></span></li>
                        <?php endforeach; ?>
                    </ul>
                    <dl class="portal-order-meta">
                        <div><dt>Pickup name</dt><dd><?= h($order['recipient']) ?></dd></div>
                        <div><dt>Collection</dt><dd>Coffee / Co. café counter</dd></div>
                        <?php if (!empty($order['pickup_phone'])): ?><div><dt>Phone</dt><dd><?= h($order['pickup_phone']) ?></dd></div><?php endif; ?>
                    </dl>
                    <footer class="portal-order-total"><span>Total · Pay at pickup</span><strong>RM <?= h(number_format((float)$order['total'], 2)) ?></strong></footer>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php page_end(true); ?>
