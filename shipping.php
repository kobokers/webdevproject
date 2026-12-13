<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/onyx-layout.php';


$deliveryAreas = [
    ['area' => 'Klang Valley',        'fee' => '5.00',  'time' => '1 to 2 working days'],
    ['area' => 'Rest of Peninsular Malaysia', 'fee' => '8.00', 'time' => '2 to 4 working days'],
    ['area' => 'Johor',   'fee' => '15.00', 'time' => '5 to 7 working days'],
];

page_start('Shipping Information');
?>

<style>
.shipping-page {
    max-width: 52rem;
    padding-bottom: 2rem;
}

.shipping-intro {
    color: #66564a;
}

.shipping-page section {
    margin-top: 2.5rem;
}

/* The three steps sit side by side */
.shipping-steps {
    display: flex;
    gap: 1rem;
}

.shipping-step {
    flex: 1;
    background: white;
    border: 1px solid #d8c9b9;
    border-radius: 8px;
    padding: 1.2rem;
}

.shipping-step h3 {
    margin-top: 0;
}

.shipping-help {
    background: #eee5d9;
    border-radius: 12px;
    padding: 1.5rem;
}

.shipping-help h2 {
    margin-top: 0;
}

/* On small screens, stack the steps on top of each other */
@media (max-width: 600px) {
    .shipping-steps {
        flex-direction: column;
    }
}
</style>

<div class="shipping-page">

    <p class="shipping-intro">
        We deliver coffee across Malaysia. Find your area below to see
        the delivery fee and estimated delivery time.
    </p>

    <!-- DELIVERY FEES TABLE -->
    <section>
        <h2>Delivery Fees and Times</h2>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Area</th>
                        <th scope="col">Fee (RM)</th>
                        <th scope="col">Estimated time</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Repeat one table row for each delivery area -->
                    <?php foreach ($deliveryAreas as $delivery): ?>
                        <tr>
                            <td><?= h($delivery['area']) ?></td>
                            <td><?= h($delivery['fee']) ?></td>
                            <td><?= h($delivery['time']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <p>
            The total shown at checkout is for products only and does not
            include the delivery fee.
        </p>
    </section>

    <!-- HOW DELIVERY WORKS -->
    <section>
        <h2>How Delivery Works</h2>

        <div class="shipping-steps">
            <div class="shipping-step">
                <h3>1. Order</h3>
                <p>Sign in, check your cart and enter your delivery details.</p>
            </div>

            <div class="shipping-step">
                <h3>2. Prepare</h3>
                <p>We process your order and pack your products.</p>
            </div>

            <div class="shipping-step">
                <h3>3. Deliver</h3>
                <p>Your order is shipped to the address you gave us.</p>
            </div>
        </div>
    </section>

    <!-- ADDRESS ADVICE -->
    <section>
        <h2>Before You Order</h2>
        <ul>
            <li>Enter the full name of the person receiving the order.</li>
            <li>Include your unit number, street, postcode, city and state.</li>
            <li>Check your address carefully before placing the order.</li>
        </ul>
    </section>

    <!-- HELP SECTION -->
    <section class="shipping-help">
        <h2>Have a Question?</h2>
        <p>
            Read our <a href="faq.php">frequently asked questions</a>
            about accounts, orders and delivery.
        </p>
    </section>

</div>

<?php
page_end();
?>
