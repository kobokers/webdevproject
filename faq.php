
<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/site-layout.php';

page_start('Frequently Asked Questions');
?>

<style>
.faq-page {
    max-width: 52rem;
    margin: auto;
    padding-bottom: 2rem;
}

.faq-intro {
    text-align: center;
    padding: 2.5rem 1rem;
}

.faq-intro h2 {
    font-size: clamp(2rem, 5vw, 3rem);
    margin-bottom: .5rem;
}

.faq-intro p {
    color: #806653;
}

.faq-search-wrapper {
    position: relative;
    max-width: 38rem;
    margin: 1.5rem auto;
}

.faq-search {
    width: 100%;
    display: block;
    padding: .9rem 3rem .9rem 1rem;
    border-radius: 8px;
    background: white;
}

.faq-clear {
    position: absolute;
    right: .7rem;
    top: 50%;
    transform: translateY(-50%);
    background: transparent;
    color: #6b3420;
    border: none;
    padding: .3rem;
    cursor: pointer;
    display: none;
}

.faq-clear.visible {
    display: block;
}

.faq-categories {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: .6rem;
    margin: 1.5rem 0 2rem;
}

.faq-categories button {
    border-radius: 30px;
    padding: .55rem 1rem;
    transition: background .2s, color .2s;
}

.faq-categories button.active,
.faq-categories button:hover {
    background: #806653;
    color: white;
}

.faq-group {
    margin-bottom: 2rem;
}

.faq-group h2 {
    font-size: 1.4rem;
    margin-bottom: 1rem;
}

.faq-item {
    border-bottom: 1px solid #d8c9b9;
    padding: 1rem 0;
}

.faq-item summary {
    cursor: pointer;
    font-weight: 600;
    list-style: none;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 1rem;
}

.faq-item summary::-webkit-details-marker {
    display: none;
}

.faq-item summary::after {
    content: '+';
    color: #6b3420;
    font-size: 1.4rem;
    flex-shrink: 0;
}

.faq-item[open] summary::after {
    content: '−';
}

.faq-item p {
    color: #66564a;
    margin-bottom: 0;
    padding-top: .6rem;
}

.faq-empty {
    text-align: center;
    padding: 2rem;
    display: none;
    color: #806653;
}

.faq-contact {
    background: #eee5d9;
    border-radius: 12px;
    padding: 2rem;
    text-align: center;
    margin: 3rem 0;
}

.faq-contact h2 {
    margin-top: 0;
}

.faq-contact a {
    display: inline-block;
    margin-top: .7rem;
    background: #4f2b1d;
    color: white;
    text-decoration: none;
    padding: .7rem 1.2rem;
    border-radius: 6px;
}

.faq-contact a:hover {
    background: #6b3420;
}

.faq-item[hidden],
.faq-group[hidden] {
    display: none;
}

@media (max-width: 600px) {
    .faq-intro {
        padding: 1.5rem 0;
    }

    .faq-categories {
        gap: .5rem;
    }

    .faq-categories button {
        font-size: .85rem;
        padding: .5rem .8rem;
    }

    .faq-contact {
        padding: 1.5rem 1rem;
    }
}
</style>

<div class="faq-page">

    <section class="faq-intro">
        <h2>How Can We Help You?</h2>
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
    </section>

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

    <!-- CONTACT SECTION -->
    <section class="faq-contact">
        <h2>Still Have Questions?</h2>

        <p>
            Need more assistance? Please contact the coffee shop team
            through the available support channel.
        </p>

        <a href="contact.php">Contact the Coffee / Co. team</a>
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
page_end();
?>
