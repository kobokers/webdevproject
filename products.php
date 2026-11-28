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

$products = db()->query('SELECT id, name, category, price, sale_price, stock, is_active FROM products ORDER BY name, id');
page_start('Admin products', '../');
?>
<h2><?= $editing ? 'Edit product' : 'Add product' ?></h2>
<?php if ($error !== ''): ?><p role="alert"><?= h($error) ?></p><?php endif; ?>
<form method="post" action="products.php" class="fields">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= h($product['id']) ?>">
    <label>Name <input name="name" maxlength="120" value="<?= h($product['name']) ?>" required></label>
    <label>Category <input name="category" maxlength="80" value="<?= h($product['category']) ?>" required></label>
    <label>Description <textarea name="description" maxlength="5000" required><?= h($product['description']) ?></textarea></label>
    <label>Price (RM) <input name="price" type="number" min="0.01" max="99999999.99" step="0.01" value="<?= h($product['price']) ?>" required></label>
    <label>Sale price (RM, optional) <input name="sale_price" type="number" min="0.01" max="99999999.99" step="0.01" value="<?= h($product['sale_price']) ?>"></label>
    <label>Stock <input name="stock" type="number" min="0" max="1000000" value="<?= h($product['stock']) ?>" required></label>
    <label>Image path (optional) <input name="image_path" maxlength="255" value="<?= h($product['image_path']) ?>"></label>
    <label><input name="is_featured" type="checkbox" value="1" <?= $product['is_featured'] ? 'checked' : '' ?>> Featured</label>
    <label><input name="is_active" type="checkbox" value="1" <?= $product['is_active'] ? 'checked' : '' ?>> Available in shop</label>
    <button name="action" value="save">Save product</button>
    <?php if ($editing): ?><a href="products.php">Cancel editing</a><?php endif; ?>
</form>
<h2>Inventory</h2>
<div class="table-wrap">
    <table>
        <thead><tr><th scope="col">Product</th><th scope="col">Category</th><th scope="col">Price (RM)</th><th scope="col">Stock</th><th scope="col">Status</th><th scope="col">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($products as $row): ?>
            <tr>
                <th scope="row"><?= h($row['name']) ?></th>
                <td><?= h($row['category']) ?></td><td><?= h($row['sale_price'] ?? $row['price']) ?></td>
                <td><?= h($row['stock']) ?></td><td><?= $row['is_active'] ? 'Active' : 'Archived' ?></td>
                <td>
                    <a href="?edit=<?= h($row['id']) ?>">Edit</a>
                    <?php if ($row['is_active']): ?>
                        <form method="post" action="products.php">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= h($row['id']) ?>">
                            <button name="action" value="archive">Archive</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php page_end(); ?>
