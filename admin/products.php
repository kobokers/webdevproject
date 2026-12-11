<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/onyx-layout.php';
require_admin();

$error = '';
$editing = false;
$product = [
    'id' => '', 'name' => '', 'description' => '', 'category' => '', 'price' => '',
    'sale_price' => '', 'stock' => '0', 'image_path' => '', 'is_featured' => 0, 'is_active' => 1,
];

if (is_post()) {
    check_csrf();
    $action = post('action');
    $id = filter_var(post('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($action === 'archive' && $id !== false) {
        $query = db()->prepare('UPDATE products SET is_active = FALSE WHERE id = ?');
        $query->execute([$id]);
        redirect('products.php');
    }
    if ($action !== 'save' || (post('id') !== '' && $id === false)) {
        http_response_code(400);
        exit('Invalid product request.');
    }

    $editing = $id !== false;
    $product['id'] = $editing ? $id : '';
    foreach (['name', 'description', 'category', 'price', 'sale_price', 'stock', 'image_path'] as $field) {
        $product[$field] = trim(post($field));
    }
    $product['is_featured'] = (int)(post('is_featured') === '1');
    $product['is_active'] = (int)(post('is_active') === '1');
    $stock = filter_var($product['stock'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 1000000]]);
    $pricePattern = '/^[0-9]{1,8}(?:\.[0-9]{1,2})?$/D';
    $sale = $product['sale_price'];
    $image = $product['image_path'];

    if ($product['name'] === '' || strlen($product['name']) > 120
        || $product['category'] === '' || strlen($product['category']) > 80
        || $product['description'] === '' || strlen($product['description']) > 5000) {
        $error = 'Enter a name, category and description within the form limits.';
    } elseif (!preg_match($pricePattern, $product['price']) || cents($product['price']) < 1
        || ($sale !== '' && (!preg_match($pricePattern, $sale)
            || cents($sale) < 1 || cents($sale) >= cents($product['price']))) || $stock === false) {
        $error = 'Enter a positive price, a lower positive sale price if applicable, and valid stock.';
    } elseif ($image !== '' && (strlen($image) > 255
        || !preg_match('~^assets/images/(?:[a-z0-9_-]+/)*[a-z0-9_-]+\.(?:jpe?g|png|webp|gif)$~iD', $image))) {
        $error = 'Use a project image path such as assets/images/house-blend.jpg.';
    } else {
        $values = [
            $product['name'], $product['description'], $product['category'], $product['price'],
            $sale === '' ? null : $sale, $stock, $image === '' ? null : $image,
            $product['is_featured'], $product['is_active'],
        ];
        if ($editing) {
            $query = db()->prepare('UPDATE products SET name = ?, description = ?, category = ?, price = ?,
                sale_price = ?, stock = ?, image_path = ?, is_featured = ?, is_active = ? WHERE id = ?');
            $values[] = $id;
        } else {
            $query = db()->prepare('INSERT INTO products
                (name, description, category, price, sale_price, stock, image_path, is_featured, is_active)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        }
        $query->execute($values);
        redirect('products.php');
    }
} elseif (isset($_GET['edit'])) {
    $id = filter_var($_GET['edit'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $query = db()->prepare('SELECT * FROM products WHERE id = ?');
    $query->execute([$id ?: 0]);
    $product = $query->fetch();
    if (!$product) {
        http_response_code(404);
        exit('Product not found.');
    }
    $editing = true;
}

$products = db()->query('SELECT id, name, category, price, sale_price, stock, is_active FROM products ORDER BY name, id')->fetchAll();
$activeProducts = count(array_filter($products, static fn(array $row): bool => (bool)$row['is_active']));
$lowStockProducts = count(array_filter($products, static fn(array $row): bool => (bool)$row['is_active'] && (int)$row['stock'] > 0 && (int)$row['stock'] <= 5));
page_start('Admin products', '../');
?>
<div class="akmal-admin-intro">
    <p class="akmal-eyebrow">STOREFRONT CONTROL</p>
    <p class="akmal-page-lede">Keep your coffee catalogue current, clear, and ready for customers.</p>
</div>
<section class="akmal-admin-stats" aria-label="Catalogue summary">
    <article><span>Catalogue items</span><strong><?= count($products) ?></strong></article>
    <article><span>Active in shop</span><strong><?= $activeProducts ?></strong></article>
    <article><span>Running low</span><strong><?= $lowStockProducts ?></strong></article>
</section>
<div class="akmal-admin-grid">
    <section class="akmal-panel akmal-product-editor">
        <div class="akmal-panel-heading">
            <div><p class="akmal-eyebrow"><?= $editing ? 'UPDATE LISTING' : 'CATALOGUE' ?></p><h2><?= $editing ? 'Edit product' : 'Add a product' ?></h2></div>
            <?php if ($editing): ?><span class="akmal-edit-badge">Editing</span><?php endif; ?>
        </div>
        <?php if ($error !== ''): ?><p class="akmal-alert" role="alert"><?= h($error) ?></p><?php endif; ?>
        <form method="post" action="products.php" class="akmal-product-form">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= h($product['id']) ?>">
            <label class="akmal-span-two">Product name <input name="name" maxlength="120" placeholder="e.g. House Blend" value="<?= h($product['name']) ?>" required></label>
            <label>Category <input name="category" maxlength="80" placeholder="Whole Bean" value="<?= h($product['category']) ?>" required></label>
            <label>Stock <input name="stock" type="number" min="0" max="1000000" value="<?= h($product['stock']) ?>" required></label>
            <label>Price (RM) <input name="price" type="number" min="0.01" max="99999999.99" step="0.01" placeholder="36.00" value="<?= h($product['price']) ?>" required></label>
            <label>Sale price (RM) <input name="sale_price" type="number" min="0.01" max="99999999.99" step="0.01" placeholder="Optional" value="<?= h($product['sale_price']) ?>"></label>
            <label class="akmal-span-two">Description <textarea name="description" maxlength="5000" placeholder="Describe the roast, flavour, and format." required><?= h($product['description']) ?></textarea></label>
            <label class="akmal-span-two">Image path <input name="image_path" maxlength="255" placeholder="assets/images/house-blend.jpg" value="<?= h($product['image_path']) ?>"></label>
            <div class="akmal-checkboxes akmal-span-two">
                <label><input name="is_featured" type="checkbox" value="1" <?= $product['is_featured'] ? 'checked' : '' ?>> Feature on home page</label>
                <label><input name="is_active" type="checkbox" value="1" <?= $product['is_active'] ? 'checked' : '' ?>> Available in shop</label>
            </div>
            <div class="akmal-form-actions akmal-span-two">
                <button class="akmal-button" name="action" value="save"><?= $editing ? 'Save changes' : 'Add product' ?><span aria-hidden="true">→</span></button>
                <?php if ($editing): ?><a class="akmal-text-link" href="products.php">Cancel editing</a><?php endif; ?>
            </div>
        </form>
    </section>

    <section class="akmal-panel akmal-inventory-panel">
        <div class="akmal-panel-heading">
            <div><p class="akmal-eyebrow">LIVE CATALOGUE</p><h2>Inventory</h2></div>
            <span class="akmal-inventory-count"><?= count($products) ?> items</span>
        </div>
        <div class="table-wrap akmal-inventory-table">
            <table>
                <thead><tr><th scope="col">Product</th><th scope="col">Category</th><th scope="col">Price</th><th scope="col">Stock</th><th scope="col">Status</th><th scope="col"><span class="akmal-sr-only">Actions</span></th></tr></thead>
                <tbody>
                <?php foreach ($products as $row): ?>
                    <tr>
                        <th scope="row"><span class="akmal-product-name"><?= h($row['name']) ?></span></th>
                        <td><?= h($row['category']) ?></td><td>RM <?= h($row['sale_price'] ?? $row['price']) ?></td>
                        <td><?= h($row['stock']) ?></td>
                        <td><span class="akmal-status <?= $row['is_active'] ? 'is-active' : 'is-archived' ?>"><?= $row['is_active'] ? 'Active' : 'Archived' ?></span></td>
                        <td class="akmal-actions">
                            <a class="akmal-text-link" href="?edit=<?= h($row['id']) ?>">Edit</a>
                            <?php if ($row['is_active']): ?>
                                <form method="post" action="products.php">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= h($row['id']) ?>">
                                    <button class="akmal-archive-button" name="action" value="archive" aria-label="Archive <?= h($row['name']) ?>">Archive</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?php page_end(); ?>
