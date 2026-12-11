# Coffee Shop . Web Dev Project

The backend contribution provides customer accounts, product administration, café pickup checkout and a customer order history at `shop/orders.php`. Customers can follow order statuses from their account. It uses PHP 8.1+ with PDO MySQL and an InnoDB database. The storefront currency is Malaysian ringgit (RM).

## Run on CachyOS or Arch Linux

The project needs PHP with PDO MySQL and MariaDB. Initialize MariaDB once after installing it, then start the service:

```sh
sudo mariadb-install-db --user=mysql --basedir=/usr --datadir=/var/lib/mysql
sudo systemctl enable --now mariadb
```

If MariaDB has already been initialized, skip `mariadb-install-db` and just start the service. Create the tables and demo catalog from the project directory:

```sh
sudo mariadb < database/schema.sql
sudo mariadb < database/seed.sql
sudo mariadb -e "CREATE USER IF NOT EXISTS 'coffee_app'@'127.0.0.1' IDENTIFIED BY 'coffee-dev'; GRANT ALL PRIVILEGES ON coffee_shop.* TO 'coffee_app'@'127.0.0.1';"
```

Start PHP's local development server with its MySQL driver enabled:

```sh
env COFFEE_DB_USER=coffee_app COFFEE_DB_PASSWORD=coffee-dev php -d extension=pdo_mysql -S 127.0.0.1:8000
```

Then open [the storefront](http://127.0.0.1:8000). Register at [the account page](http://127.0.0.1:8000/login.php) to create a local account. To test product administration, promote that account with `sudo mariadb -e "UPDATE coffee_shop.users SET role = 'admin' WHERE email = 'your-email@example.test';"`, sign out and back in, then visit [Admin Products](http://127.0.0.1:8000/admin/products.php).

Stop the development server with Ctrl+C. The sample database user and password above are for local development only.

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

PDO defaults to `127.0.0.1`, database `coffee_shop`, and the standard local XAMPP root account with an empty password. If the local setup differs, set `COFFEE_DB_HOST`, `COFFEE_DB_NAME`, `COFFEE_DB_USER` and `COFFEE_DB_PASSWORD` in the PHP process environment as needed. For production, also set `APP_ENV=production`, use a non-root database account with a non-empty password, set `COFFEE_FORCE_SECURE_COOKIES=1` when TLS terminates at a trusted reverse proxy, and keep PHP `display_errors` off with `log_errors` on. Re-import `database/schema.sql` after updates to add new tables to an existing database; apply any files in `database/migrations/` once, in filename order, to update existing tables.

## Team integration

- Load `includes/bootstrap.php` before output on PHP pages that need database or session access. It starts the session and exposes `db()`, `h()` for HTML escaping, and `require_admin()` for protected pages. Include `<?= csrf_field() ?>` in POST forms and call `check_csrf()` before processing changes.
- `$_SESSION['user_id']` is the signed-in user's integer ID. Customer order queries must restrict results to that ID. Admin code uses `require_admin()`, which checks the role in the database.
- The cart uses product IDs as keys and quantities as values, e.g. `$_SESSION['cart'] = [1 => 2, 3 => 1];`. Each quantity is 1 through 99, with at most 100 distinct items. Add-to-cart and cart pages should use the same limits, validate submitted input and read live stock and pricing from the database. Link checkout to `shop/checkout.php` from the project root or `checkout.php` from the `shop` directory.
- Catalog queries should use `WHERE is_active = TRUE`. Add `AND is_featured = TRUE` for featured items or `AND sale_price IS NOT NULL` for deals. Use `COALESCE(sale_price, price)` for the current price. Optional image paths start at the project root under `assets/images/`.
- Archiving implements product removal from sale while retaining the row referenced by earlier orders. Order items also retain the product name and price as sold. The checkout creates a pending order with shipping details and the merchandise total in RM.
- `includes/site-layout.php` and `assets/css/base.css` give the assigned pages a simple responsive layout pending the group's shared header, navigation and style guide.
- See [Backend contribution](docs/backend-contribution.md) for draft Chapters 3 and 4 text.

## GitHub workflow

Create a feature branch from the latest shared branch in GitHub Desktop. Add or integrate these files, review the changed files, commit, publish the branch and open a pull request for a teammate to review. If the repository already has a schema, layout or cart contract, reconcile those shared files with the owners during integration.

GitHub Actions runs on pushes and pull requests to `main`. It checks PHP syntax on PHP 8.1 and 8.5, loads the schema and sample data into MariaDB, then verifies database connectivity, required tables and seed data. There is no automatic deployment configured because this project has no deployment host yet.
