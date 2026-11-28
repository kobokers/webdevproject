# Coffee Shop . Web Dev Project

The backend contribution provides customer accounts, product administration and order placement. It uses PHP 8.1+ with PDO MySQL and an InnoDB database. The storefront currency is Malaysian ringgit (RM).

## Run on XAMPP

1. Place this project in the XAMPP document root under `webdevproject` (for example, `C:\xampp\htdocs\webdevproject`).
2. Start Apache and MySQL from the XAMPP Control Panel. In phpMyAdmin, import `database/schema.sql`, followed by `database/seed.sql` once. The schema creates `coffee_shop`. The seed adds three demonstration products.
3. Open [the account page](http://localhost/webdevproject/login.php) and register a local test account. Register a separate account for admin testing.
4. In the local phpMyAdmin SQL tab, promote the intended admin account. Substitute the email used during registration.

   ```sql
   UPDATE coffee_shop.users
   SET role = 'admin'
   WHERE email = 'admin@example.test';
   ```

5. Sign out and back in as the admin, then open [Admin Products](http://localhost/webdevproject/admin/products.php). Add, edit and archive a sample product. Restore availability by editing the archived product.
6. Once the team cart is connected, sign in as a customer, add an active item to the cart and visit [Checkout](http://localhost/webdevproject/shop/checkout.php). Enter delivery details and place the order. Confirm the matching records in `orders` and `order_items` and the reduced quantity in `products.stock`.

PDO defaults to `127.0.0.1`, database `coffee_shop`, and the standard local XAMPP root account with an empty password. If the local setup differs, set `COFFEE_DB_HOST`, `COFFEE_DB_NAME`, `COFFEE_DB_USER` and `COFFEE_DB_PASSWORD` in the PHP process environment as needed. Set PHP's `display_errors` to `Off` and `log_errors` to `On` for a shared environment.

## Team integration

- Load `includes/bootstrap.php` before output on PHP pages that need database or session access. It starts the session and exposes `db()`, `h()` for HTML escaping, and `require_admin()` for protected pages. Include `<?= csrf_field() ?>` in POST forms and call `check_csrf()` before processing changes.
- `$_SESSION['user_id']` is the signed-in user's integer ID. Customer order queries must restrict results to that ID. Admin code uses `require_admin()`, which checks the role in the database.
- The cart uses product IDs as keys and quantities as values, e.g. `$_SESSION['cart'] = [1 => 2, 3 => 1];`. Each quantity is 1 through 99, with at most 100 distinct items. Add-to-cart and cart pages should use the same limits, validate submitted input and read live stock and pricing from the database. Link checkout to `shop/checkout.php` from the project root or `checkout.php` from the `shop` directory.
- Catalog queries should use `WHERE is_active = TRUE`. Add `AND is_featured = TRUE` for featured items or `AND sale_price IS NOT NULL` for deals. Use `COALESCE(sale_price, price)` for the current price. Optional image paths start at the project root under `assets/images/`.
- Archiving implements product removal from sale while retaining the row referenced by earlier orders. Order items also retain the product name and price as sold. The checkout creates a pending order with shipping details and the merchandise total in RM.
- `includes/onyx-layout.php` and `assets/css/onyx.css` give the assigned pages a simple responsive layout pending the group's shared header, navigation and style guide.
- See [Akmal’s report contribution](docs/onyx-report.md) for draft Chapters 3 and 4 text.

## GitHub workflow

Create a feature branch from the latest shared branch in GitHub Desktop. Add or integrate these files, review the changed files, commit, publish the branch and open a pull request for a teammate to review. If the repository already has a schema, layout or cart contract, reconcile those shared files with the owners during integration.
