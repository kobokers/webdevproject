<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/onyx-layout.php';

if (!isset($_SESSION['user_id'])) {
    redirect('../login.php?mode=login&next=checkout');
}

function cart_lines(PDO $connection, array $cart, bool $lock = false): array
{
    if (count($cart) > 100) {
        throw new DomainException('Reduce the cart to at most 100 different products.');
    }
    ksort($cart, SORT_NUMERIC);
    $query = $connection->prepare(
        'SELECT id, name, price, sale_price, stock, is_active FROM products WHERE id = ?'
        . ($lock ? ' FOR UPDATE' : '')
    );
    $lines = [];
    foreach ($cart as $id => $quantity) {
        $id = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $quantity = filter_var($quantity, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 99]]);
        if ($id === false || $quantity === false) {
            throw new DomainException('Update the cart before checking out.');
        }
        $query->execute([$id]);
        $product = $query->fetch();
        if (!$product || !$product['is_active'] || $quantity > (int)$product['stock']) {
            throw new DomainException('A product is unavailable in the requested quantity. Update your cart.');
        }
        $product['quantity'] = $quantity;
        $product['unit_cents'] = cents($product['sale_price'] ?? $product['price']);
        $product['line_cents'] = $product['unit_cents'] * $quantity;
        $lines[] = $product;
    }
    return $lines;
}

function checkout_quote(array $lines): string
{
    return hash('sha256', serialize(array_column($lines, 'unit_cents', 'id'))
        . serialize(array_column($lines, 'quantity', 'id')));
}

$cart = $_SESSION['cart'] ?? [];
$receipt = $_SESSION['order_receipt'] ?? null;
$error = '';
$recipient = '';
$address = '';
$lines = [];
$total = 0;
$quote = '';

if (is_post()) {
    check_csrf();
    $recipient = trim(post('recipient'));
    $address = trim(post('shipping_address'));
    if (!$cart) {
        $error = 'Your cart is empty.';
    } elseif ($recipient === '' || strlen($recipient) > 100 || $address === '' || strlen($address) > 500) {
        $error = 'Enter a recipient and shipping address within the form limits.';
    } else {
        $connection = db();
        $connection->beginTransaction();
        try {
            $lines = cart_lines($connection, $cart, true);
            $quote = checkout_quote($lines);
            if (!hash_equals($quote, post('quote'))) {
                throw new DomainException('The cart or price changed. Review the updated total before ordering.');
            }
            $total = array_sum(array_column($lines, 'line_cents'));
            if ($total > 999999999999) {
                throw new DomainException('Reduce the cart total before ordering.');
            }
            $order = $connection->prepare('INSERT INTO orders (user_id, recipient, shipping_address, total) VALUES (?, ?, ?, ?)');
            $order->execute([$_SESSION['user_id'], $recipient, $address, money($total)]);
            $orderId = (int)$connection->lastInsertId();
            $item = $connection->prepare(
                'INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity) VALUES (?, ?, ?, ?, ?)'
            );
            $stock = $connection->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');
            foreach ($lines as $line) {
                $item->execute([$orderId, $line['id'], $line['name'], money($line['unit_cents']), $line['quantity']]);
                $stock->execute([$line['quantity'], $line['id']]);
            }
            $connection->commit();
            unset($_SESSION['cart']);
            $_SESSION['order_receipt'] = $orderId;
            redirect('checkout.php?placed=1');
        } catch (DomainException $exception) {
            $connection->rollBack();
            $error = $exception->getMessage();
        } catch (Throwable $exception) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            error_log($exception->getMessage());
            $error = 'The order could not be placed. Try again.';
        }
    }
}

if ($cart) {
    try {
        $lines = cart_lines(db(), $cart);
        $total = array_sum(array_column($lines, 'line_cents'));
        $quote = checkout_quote($lines);
    } catch (DomainException $exception) {
        $lines = [];
        $error = $exception->getMessage();
    }
}

page_start('Checkout', '../');
?>
<p class="akmal-page-lede">Review your coffee and add a delivery address to place your order.</p>
<?php if ($error !== ''): ?><p class="akmal-alert" role="alert"><?= h($error) ?></p><?php endif; ?>
<?php if (isset($_GET['placed']) && $receipt !== null): ?>
    <section class="akmal-order-confirmation" role="status">
        <span class="akmal-confirmation-mark" aria-hidden="true">✓</span>
        <div><p class="akmal-eyebrow">ORDER CONFIRMED</p><h2>Your coffee is on its way.</h2><p>Order #<?= h($receipt) ?> was placed successfully. Thanks for choosing Coffee / Co.</p></div>
        <a class="akmal-button akmal-button-light" href="../deals.php">Keep shopping <span aria-hidden="true">→</span></a>
    </section>
<?php endif; ?>
<?php if (!$cart && !isset($_GET['placed'])): ?>
    <section class="akmal-empty-cart">
        <span class="akmal-empty-icon" aria-hidden="true">☕</span>
        <h2>Your cart is taking a coffee break.</h2>
        <p>Find something freshly roasted and we’ll save it here.</p>
        <a class="akmal-button" href="../deals.php">Browse the shop <span aria-hidden="true">→</span></a>
    </section>
<?php endif; ?>
<?php if (is_file(__DIR__ . '/cart.php')): ?><p class="akmal-back-link"><a href="cart.php">← Back to cart</a></p><?php endif; ?>
<?php if ($lines): ?>
    <div class="akmal-checkout-grid">
        <section class="akmal-panel akmal-order-panel">
            <div class="akmal-panel-heading"><div><p class="akmal-eyebrow">YOUR SELECTION</p><h2>Order summary</h2></div><span class="akmal-inventory-count"><?= count($lines) ?> <?= count($lines) === 1 ? 'item' : 'items' ?></span></div>
            <div class="table-wrap akmal-order-table">
                <table>
                    <thead><tr><th scope="col">Product</th><th scope="col">Qty</th><th scope="col">Subtotal</th></tr></thead>
                    <tbody>
                    <?php foreach ($lines as $line): ?>
                        <tr><th scope="row"><?= h($line['name']) ?></th><td><?= h($line['quantity']) ?></td><td>RM <?= h(money($line['line_cents'])) ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                    <tfoot><tr><th scope="row" colspan="2">Total</th><td>RM <?= h(money($total)) ?></td></tr></tfoot>
                </table>
            </div>
            <p class="akmal-order-note"><span aria-hidden="true">✓</span> Your order total is confirmed before checkout.</p>
        </section>
        <section class="akmal-panel akmal-delivery-panel">
            <div class="akmal-panel-heading"><div><p class="akmal-eyebrow">DELIVERY DETAILS</p><h2>Where should we send it?</h2></div></div>
            <form method="post" action="checkout.php" class="akmal-delivery-form">
                <?= csrf_field() ?>
                <input type="hidden" name="quote" value="<?= h($quote) ?>">
                <label>Recipient name <input name="recipient" autocomplete="shipping name" maxlength="100" value="<?= h($recipient) ?>" placeholder="Name for delivery" required></label>
                <label>Shipping address <textarea name="shipping_address" autocomplete="shipping street-address" maxlength="500" placeholder="House number, street, area" required><?= h($address) ?></textarea></label>
                <button class="akmal-button">Place order <span aria-hidden="true">→</span></button>
                <p class="akmal-secure-note"><span aria-hidden="true">▣</span> Your delivery details are used to fulfil this order.</p>
            </form>
        </section>
    </div>
<?php endif; ?>
<?php page_end(); ?>
