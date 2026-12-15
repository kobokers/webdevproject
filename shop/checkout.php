<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/site-layout.php';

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
$pickupPhone = '';
$recipientError = '';
$pickupNotes = '';
$lines = [];
$total = 0;
$quote = '';

if (is_post()) {
    check_csrf();
    $recipient = trim(post('recipient'));
    $pickupPhone = trim(post('pickup_phone'));
    $pickupNotes = trim(post('pickup_notes'));
    if (!$cart) {
        $error = 'Your cart is empty.';
    } elseif ($recipient === '' || strlen($recipient) > 100) {
        $recipientError = 'Enter the name for pickup.';
        $error = 'Check the highlighted field and try again.';
    } elseif (strlen($pickupPhone) > 30 || ($pickupPhone !== '' && !preg_match('/\A\+?[0-9().\s-]{7,30}\z/D', $pickupPhone))) {
        $error = 'Enter a valid phone number or leave the field empty.';
    } elseif (strlen($pickupNotes) > 450) {
        $error = 'Keep your note within 450 characters.';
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
            $fulfillmentDetails = 'Coffee / Co. café pickup';
            if ($pickupNotes !== '') {
                $fulfillmentDetails .= ' — Note: ' . $pickupNotes;
            }
            $order = $connection->prepare('INSERT INTO orders (user_id, recipient, pickup_phone, shipping_address, total) VALUES (?, ?, ?, ?, ?)');
            $order->execute([$_SESSION['user_id'], $recipient, $pickupPhone !== '' ? $pickupPhone : null, $fulfillmentDetails, money($total)]);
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
<?php if ($error !== ''): ?><p class="portal-alert" role="alert"><?= h($error) ?></p><?php endif; ?>
<?php if (isset($_GET['placed']) && $receipt !== null): ?>
    <section class="portal-order-confirmation" role="status">
        <span class="portal-confirmation-mark" aria-hidden="true">✓</span>
        <div><p class="portal-eyebrow">PICKUP CONFIRMED</p><h2>Your pickup order is confirmed.</h2><p>Order #<?= h($receipt) ?> is confirmed for café pickup. Pay at the counter when you collect it.</p></div>
        <a class="portal-button portal-button-light" href="orders.php">View my orders <span aria-hidden="true">→</span></a>
    </section>
<?php endif; ?>
<?php if (!$cart && !isset($_GET['placed'])): ?>
    <section class="portal-empty-cart">
        <h2>Your cart is taking a coffee break.</h2>
        <p>Find something freshly roasted and we’ll save it here.</p>
        <a class="portal-button" href="../deals.php">Browse the shop <span aria-hidden="true">→</span></a>
    </section>
<?php endif; ?>
<?php if (is_file(__DIR__ . '/cart.php')): ?><p class="portal-back-link"><a href="cart.php">← Back to cart</a></p><?php endif; ?>
<?php if ($lines): ?>
    <ol class="portal-checkout-steps" aria-label="Checkout progress">
        <li class="is-complete"><span class="portal-step-number" aria-hidden="true">✓</span><span class="portal-step-label">Review order</span></li>
        <li class="is-current" aria-current="step"><span class="portal-step-number" aria-hidden="true">2</span><span class="portal-step-label">Pickup details</span></li>
        <li><span class="portal-step-number" aria-hidden="true">3</span><span class="portal-step-label">Confirmation</span></li>
    </ol>
    <div class="portal-checkout-grid portal-cafe-checkout">
        <section class="portal-panel portal-pickup-panel">
            <h2>Pickup details</h2>
            <div class="portal-pickup-location"><span class="portal-pickup-icon" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="M12 21s7-6.1 7-12a7 7 0 1 0-14 0c0 5.9 7 12 7 12Z"/><circle cx="12" cy="9" r="2.5"/></svg></span><div><strong>Collect at Coffee / Co.</strong><p>We’ll have your order ready at the café counter.</p></div></div>
            <form method="post" action="checkout.php" class="portal-delivery-form portal-pickup-form" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="quote" value="<?= h($quote) ?>">
                <div class="portal-checkout-field">
                    <label for="pickup-name">Name for pickup <span class="portal-required-marker" aria-hidden="true">*</span></label>
                    <input id="pickup-name" name="recipient" autocomplete="name" maxlength="100" value="<?= h($recipient) ?>" placeholder="Name to call at the counter" required aria-describedby="pickup-name-error"<?= $recipientError !== '' ? ' aria-invalid="true"' : '' ?>>
                    <span class="portal-field-error" id="pickup-name-error" role="alert"<?= $recipientError === '' ? ' hidden' : '' ?>><?= h($recipientError) ?></span>
                </div>
                <div class="portal-checkout-field">
                    <label for="pickup-phone">Phone number <span class="portal-optional-label">OPTIONAL</span></label>
                    <input id="pickup-phone" name="pickup_phone" type="tel" autocomplete="tel" maxlength="30" value="<?= h($pickupPhone) ?>" placeholder="So we can text you when it’s ready">
                </div>
                <div class="portal-checkout-field">
                    <label for="pickup-notes">Notes for the barista <span class="portal-optional-label">OPTIONAL</span></label>
                    <textarea id="pickup-notes" name="pickup_notes" rows="3" maxlength="450" placeholder="Anything we should know about your order?"><?= h($pickupNotes) ?></textarea>
                </div>
                <button class="portal-button"><span>Confirm pickup order <span aria-hidden="true">→</span></span></button>
            </form>
        </section>
        <section class="portal-panel portal-order-panel" aria-label="Order summary">
            <details class="portal-summary-details" open>
                <summary><span class="portal-summary-title">Order summary</span><span class="portal-summary-mobile-total">RM <?= h(money($total)) ?></span></summary>
                <div class="portal-summary-content">
                    <p class="portal-summary-item-count"><?= count($lines) ?> <?= count($lines) === 1 ? 'item' : 'items' ?></p>
                    <ul class="portal-summary-items">
                        <?php foreach ($lines as $line): ?>
                            <li><div><strong><?= h($line['name']) ?></strong><span>Qty <?= h($line['quantity']) ?></span></div><span class="portal-summary-price">RM <?= h(money($line['line_cents'])) ?></span></li>
                        <?php endforeach; ?>
                    </ul>
                    <dl class="portal-summary-totals">
                        <div><dt>Subtotal</dt><dd>RM <?= h(money($total)) ?></dd></div>
                        <div class="portal-summary-grand-total"><dt>Total</dt><dd>RM <?= h(money($total)) ?></dd></div>
                    </dl>
                    <div class="portal-cafe-total-note"><span aria-hidden="true">✓</span><p><strong>Pay at pickup</strong><br>Your total is confirmed now. Pay at the café counter when you collect your order.</p></div>
                </div>
            </details>
        </section>
    </div>
    <script>
    (function () {
        var form = document.querySelector('.portal-pickup-form');
        var nameField = document.getElementById('pickup-name');
        var nameError = document.getElementById('pickup-name-error');
        var summary = document.querySelector('.portal-summary-details');
        if (form && nameField && nameError) {
            form.addEventListener('submit', function (event) {
                if (nameField.value.trim() === '') {
                    event.preventDefault();
                    nameField.setAttribute('aria-invalid', 'true');
                    nameError.textContent = 'Enter the name for pickup.';
                    nameError.hidden = false;
                    nameField.focus();
                }
            });
            nameField.addEventListener('input', function () {
                if (nameField.value.trim() !== '') {
                    nameField.removeAttribute('aria-invalid');
                    nameError.hidden = true;
                }
            });
        }
        if (summary) {
            var mobile = window.matchMedia('(max-width: 900px)');
            var syncSummary = function () { summary.open = !mobile.matches; };
            syncSummary();
            mobile.addEventListener('change', syncSummary);
        }
    }());
    </script>
<?php endif; ?>
<?php page_end(true); ?>
