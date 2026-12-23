<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/site-layout.php';


$deliveryAreas = [
    ['area' => 'Klang Valley',        'fee' => '5.00',  'time' => '1 to 2 working days'],
    ['area' => 'Rest of Peninsular Malaysia', 'fee' => '8.00', 'time' => '2 to 4 working days'],
    ['area' => 'Johor',   'fee' => '15.00', 'time' => '5 to 7 working days'],
];

// false = do not print the automatic title, because we add our own <h1> below
page_start('Shipping Information', '', false);
?>

<!-- Change the number after ?v= when the CSS changes, so browsers load the new file -->
<link rel="stylesheet" href="assets/css/help-pages.css?v=3">

<div class="help-page">

    <!-- BANNER -->
    <section class="help-hero">
        <div class="help-hero-text">
            <h1>Shipping information</h1>
            <p>
                Find your area to see the delivery fee and how long your
                coffee takes to arrive.
            </p>
            <a href="deals.php" class="sf-btn sf-btn-light">Shop coffee</a>
        </div>
        <img class="help-hero-photo" src="assets/images/roastery.jpg"
             alt="Sacks of coffee beans beside a roasting machine">
    </section>

    <!-- DELIVERY FEES -->
    <section class="help-section cardboard">
        <div class="sf-wrap">
            <h2>Delivery fees and times</h2>
            <p class="help-lead">Times are estimates and count working days only.</p>

            <div class="labels">
                <!-- Repeat one label for each delivery area -->
                <?php foreach ($deliveryAreas as $delivery): ?>
                    <article class="label-card">
                        <h3><?= h($delivery['area']) ?></h3>
                        <p class="label-fee">RM <?= h($delivery['fee']) ?></p>
                        <p class="label-time">Arrives in <?= h($delivery['time']) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>

            <p class="label-note">
                The total shown at checkout is for products only and does not
                include the delivery fee.
            </p>
        </div>
    </section>

    <!-- HOW DELIVERY WORKS -->
    <section class="help-section">
        <div class="sf-wrap">
            <h2>How delivery works</h2>

            <ol class="steps">
                <li>
                    <h3>1. You order</h3>
                    <p>Sign in, check your cart and enter your delivery details.</p>
                </li>
                <li>
                    <h3>2. We pack</h3>
                    <p>We process your order and pack your products.</p>
                </li>
                <li>
                    <h3>3. We ship</h3>
                    <p>Your order is shipped to the address you gave us.</p>
                </li>
            </ol>
        </div>
    </section>

    <!-- ADDRESS ADVICE -->
    <section class="help-section address-band">
        <div class="sf-wrap address-columns">
            <div>
                <h2>Get your address right</h2>
                <ul>
                    <li>Enter the full name of the person receiving the order.</li>
                    <li>Include your unit number, street, postcode, city and state.</li>
                    <li>Check your address carefully before placing the order.</li>
                </ul>
            </div>

            <div class="address-example">
                <p>Example address</p>
                <address>
                    <strong>Your Full Name</strong><br>
                    Unit 12-3, Jalan Contoh<br>
                    50450 Kuala Lumpur<br>
                    Wilayah Persekutuan
                </address>
            </div>
        </div>
    </section>

    <!-- HELP -->
    <section class="help-contact">
        <div class="sf-wrap">
            <div>
                <h2>Still have a question?</h2>
                <p>Read our common questions or send our team a message.</p>
            </div>
            <div class="help-buttons">
                <a href="faq.php" class="sf-btn sf-btn-light">Read the FAQ</a>
                <a href="contact.php" class="sf-btn help-button-outline">Contact us</a>
            </div>
        </div>
    </section>

</div>

<?php
// Show the walking coffee cup
require __DIR__ . '/includes/welcome-cartoon.php';

// true = show the website footer
page_end(true);
?>
