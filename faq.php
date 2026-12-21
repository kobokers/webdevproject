
<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/site-layout.php';

// false = do not print the automatic title, because we add our own <h1> below
page_start('Frequently Asked Questions', '', false);
?>

<!-- Change the number after ?v= when the CSS changes, so browsers load the new file -->
<link rel="stylesheet" href="assets/css/help-pages.css?v=3">

<div class="help-page">

    <!-- BANNER WITH SEARCH -->
    <section class="help-hero">
        <div class="help-hero-text">
            <h1>How can we help you?</h1>
            <p>
                Find answers to common questions about our coffee shop,
                accounts and orders.
            </p>

            <div class="faq-search-wrapper">
                <input
                    type="search"
                    id="faqSearch"
                    class="faq-search"
                    placeholder="Search for a question..."
                    aria-label="Search frequently asked questions"
                >

                <button
                    type="button"
                    id="faqClear"
                    class="faq-clear"
                    aria-label="Clear search"
                >✕</button>
            </div>
        </div>
        <img class="help-hero-photo" src="assets/images/hero-coffee.jpg"
             alt="A cup of latte beside roasted coffee beans">
    </section>

    <!-- CATEGORIES AND QUESTIONS -->
    <div class="sf-wrap help-section faq-layout">

    <div class="faq-categories" aria-label="FAQ categories">

        <button type="button" class="active"
                data-category="all" aria-pressed="true">
            All Questions
        </button>

        <button type="button" data-category="account"
                aria-pressed="false">
            Account
        </button>

        <button type="button" data-category="orders"
                aria-pressed="false">
            Orders
        </button>

        <button type="button" data-category="products"
                aria-pressed="false">
            Products
        </button>

        <button type="button" data-category="delivery"
                aria-pressed="false">
            Delivery
        </button>

    </div>

    <div>
    <div id="faqContent">

        <!-- ACCOUNT QUESTIONS -->
        <section class="faq-group" data-group="account">
            <h2>Account & Registration</h2>

            <details class="faq-item" data-category="account">
                <summary>How do I create an account?</summary>
                <p>
                    Visit our sign-in page and select the registration
                    option. Complete the required information to create
                    your customer account.
                </p>
            </details>

            <details class="faq-item" data-category="account">
                <summary>Do I need an account to place an order?</summary>
                <p>
                    Yes. You need to sign in to your customer account
                    before proceeding with the ordering process.
                </p>
            </details>
        </section>

        <!-- ORDER QUESTIONS -->
        <section class="faq-group" data-group="orders">
            <h2>Orders & Checkout</h2>

            <details class="faq-item" data-category="orders">
                <summary>How can I place an order?</summary>
                <p>
                    Sign in to your account, add available products
                    to your cart, and proceed to checkout. Enter your
                    delivery details to submit your order.
                </p>
            </details>

            <details class="faq-item" data-category="orders">
                <summary>What happens after I place an order?</summary>
                <p>
                    The checkout system records your order with a
                    pending status and saves the ordered products
                    and their prices.
                </p>
            </details>
        </section>

        <!-- PRODUCT QUESTIONS -->
        <section class="faq-group" data-group="products">
            <h2>Products</h2>

            <details class="faq-item" data-category="products">
                <summary>Which currency does the shop use?</summary>
                <p>
                    All storefront prices are displayed in Malaysian
                    Ringgit (RM).
                </p>
            </details>

            <details class="faq-item" data-category="products">
                <summary>Why is a product unavailable?</summary>
                <p>
                    Products that are archived or inactive are not
                    displayed as available products in the storefront.
                </p>
            </details>
        </section>

        <!-- DELIVERY QUESTIONS -->
        <section class="faq-group" data-group="delivery">
            <h2>Delivery</h2>

            <details class="faq-item" data-category="delivery">
                <summary>Why do I need to provide delivery details?</summary>
                <p>
                    Delivery information is collected during checkout
                    so that your order can be associated with the
                    correct delivery details.
                </p>
            </details>
        </section>

    </div>

    <p
        id="faqEmpty"
        class="faq-empty"
        role="status"
        aria-live="polite"
    >
        No questions found. Try another search.
    </p>

    </div>
    </div>

    <!-- CONTACT SECTION -->
    <section class="help-contact">
        <div class="sf-wrap">
            <div>
                <h2>Still have a question?</h2>
                <p>Check our delivery fees or send our team a message.</p>
            </div>
            <div class="help-buttons">
                <a href="shipping.php" class="sf-btn sf-btn-light">See delivery fees</a>
                <a href="contact.php" class="sf-btn help-button-outline">Contact us</a>
            </div>
        </div>
    </section>

</div>

<script>
const searchInput = document.getElementById('faqSearch');
const clearButton = document.getElementById('faqClear');

const categoryButtons = document.querySelectorAll(
    '.faq-categories button'
);

const faqItems = document.querySelectorAll('.faq-item');
const faqGroups = document.querySelectorAll('.faq-group');
const emptyMessage = document.getElementById('faqEmpty');

let selectedCategory = 'all';

function filterFAQs() {

    const searchTerm = searchInput.value.toLowerCase().trim();

    let visibleCount = 0;

    faqItems.forEach(item => {

        const matchesCategory =
            selectedCategory === 'all' ||
            item.dataset.category === selectedCategory;

        const matchesSearch =
            item.textContent.toLowerCase().includes(searchTerm);

        const visible = matchesCategory && matchesSearch;

        item.hidden = !visible;

        if (!visible) {
            item.open = false;
        }

        if (visible) {
            visibleCount++;
        }

    });

    faqGroups.forEach(group => {

        const hasVisibleItems = [
            ...group.querySelectorAll('.faq-item')
        ].some(item => !item.hidden);

        group.hidden = !hasVisibleItems;

    });

    emptyMessage.style.display =
        visibleCount === 0 ? 'block' : 'none';

    clearButton.classList.toggle(
        'visible',
        searchInput.value.length > 0
    );
}

// CATEGORY FILTERING
categoryButtons.forEach(button => {

    button.addEventListener('click', () => {

        selectedCategory = button.dataset.category;

        categoryButtons.forEach(btn => {

            const active = btn === button;

            btn.classList.toggle('active', active);

            btn.setAttribute(
                'aria-pressed',
                String(active)
            );

        });

        filterFAQs();

    });

});

// LIVE SEARCH
searchInput.addEventListener('input', filterFAQs);

// CLEAR SEARCH
clearButton.addEventListener('click', () => {

    searchInput.value = '';

    filterFAQs();

    searchInput.focus();

});
</script>

<?php
// Show the walking coffee cup
require __DIR__ . '/includes/welcome-cartoon.php';

// true = show the website footer
page_end(true);
?>
