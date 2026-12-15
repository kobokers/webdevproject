<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/site-layout.php';
require_once __DIR__ . '/../includes/storefront-helpers.php';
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
        || !preg_match('~^(?:assets/images/(?:[a-z0-9_-]+/)*[a-z0-9_-]+\.(?:jpe?g|png|webp|gif)|uploads/products/[a-f0-9]{32}\.(?:jpe?g|png|webp))$~iD', $image))) {
        $error = 'The saved product image path is invalid. Choose a new image file.';
    } else {
        $upload = $_FILES['image_file'] ?? null;
        if (is_array($upload) && ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                $error = 'The image could not be uploaded. Choose a JPG, PNG, or WebP image under 5 MB.';
            } elseif (!isset($upload['tmp_name'], $upload['size']) || !is_uploaded_file($upload['tmp_name'])
                || (int)$upload['size'] < 1 || (int)$upload['size'] > 5 * 1024 * 1024) {
                $error = 'Choose an image file under 5 MB.';
            } else {
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($upload['tmp_name']);
                $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                if (!isset($extensions[$mime])) {
                    $error = 'Use a JPG, PNG, or WebP image file.';
                } else {
                    $uploadDirectory = dirname(__DIR__) . '/uploads/products';
                    if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
                        $error = 'The product image folder is not writable.';
                    } else {
                        $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
                        if (!move_uploaded_file($upload['tmp_name'], $uploadDirectory . '/' . $filename)) {
                            $error = 'The image could not be saved. Check the product image folder permissions.';
                        } else {
                            $image = 'uploads/products/' . $filename;
                        }
                    }
                }
            }
        }

        if ($error !== '') {
            // Keep the editor open so the admin can correct the upload or form values.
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

$products = db()->query('SELECT id, name, category, price, sale_price, stock, image_path, is_active FROM products ORDER BY name, id')->fetchAll();
$activeProducts = count(array_filter($products, static fn(array $row): bool => (bool)$row['is_active']));
$lowStockProducts = count(array_filter($products, static fn(array $row): bool => (bool)$row['is_active'] && (int)$row['stock'] > 0 && (int)$row['stock'] <= 5));
page_start('Admin products', '../');
?>
<div class="portal-admin-intro">
    <p class="portal-eyebrow">STOREFRONT CONTROL</p>
    <p class="portal-page-lede">Keep your coffee catalogue current, clear, and ready for customers.</p>
</div>
<section class="portal-admin-stats" aria-label="Catalogue summary">
    <article><span>Catalogue items</span><strong><?= count($products) ?></strong></article>
    <article><span>Active in shop</span><strong><?= $activeProducts ?></strong></article>
    <article><span>Running low</span><strong><?= $lowStockProducts ?></strong></article>
</section>
<div class="portal-admin-grid">
    <section class="portal-panel portal-product-editor">
        <div class="portal-panel-heading">
            <div><p class="portal-eyebrow"><?= $editing ? 'UPDATE LISTING' : 'CATALOGUE' ?></p><h2><?= $editing ? 'Edit product' : 'Add a product' ?></h2></div>
            <?php if ($editing): ?><span class="portal-edit-badge">Editing</span><?php endif; ?>
        </div>
        <?php if ($error !== ''): ?><p class="portal-alert" role="alert"><?= h($error) ?></p><?php endif; ?>
        <form method="post" action="products.php" class="portal-product-form" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= h($product['id']) ?>">
            <label class="portal-span-two">Product name <input name="name" maxlength="120" placeholder="e.g. House Blend" value="<?= h($product['name']) ?>" required></label>
            <label>Category <input name="category" maxlength="80" placeholder="Whole Bean" value="<?= h($product['category']) ?>" required></label>
            <label>Stock <input name="stock" type="number" min="0" max="1000000" value="<?= h($product['stock']) ?>" required></label>
            <label>Price (RM) <input name="price" type="number" min="0.01" max="99999999.99" step="0.01" placeholder="36.00" value="<?= h($product['price']) ?>" required></label>
            <label>Sale price (RM) <input name="sale_price" type="number" min="0.01" max="99999999.99" step="0.01" placeholder="Optional" value="<?= h($product['sale_price']) ?>"></label>
            <label class="portal-span-two">Description <textarea name="description" maxlength="5000" placeholder="Describe the roast, flavour, and format." required><?= h($product['description']) ?></textarea></label>
            <input type="hidden" name="image_path" value="<?= h($product['image_path']) ?>">
            <?php $currentImage = sf_image($product['image_path']); ?>
            <?php if ($currentImage !== ''): ?><div class="portal-image-preview portal-span-two"><img src="<?= h('../' . $currentImage) ?>" alt="Current image for <?= h($product['name']) ?>"><span>Current product image</span></div><?php endif; ?>
            <label class="portal-span-two">Product image <input name="image_file" type="file" accept="image/jpeg,image/png,image/webp"></label>
            <p class="portal-image-help portal-span-two">Choose a JPG, PNG, or WebP image up to 5 MB.<?= $product['image_path'] !== '' ? ' Current image: ' . h(basename($product['image_path'])) . '. Upload a new file to replace it.' : '' ?></p>
            <div class="portal-checkboxes portal-span-two">
                <label><input name="is_featured" type="checkbox" value="1" <?= $product['is_featured'] ? 'checked' : '' ?>> Feature on home page</label>
                <label><input name="is_active" type="checkbox" value="1" <?= $product['is_active'] ? 'checked' : '' ?>> Available in shop</label>
            </div>
            <div class="portal-form-actions portal-span-two">
                <button class="portal-button" name="action" value="save"><?= $editing ? 'Save changes' : 'Add product' ?><span aria-hidden="true">→</span></button>
                <?php if ($editing): ?><a class="portal-text-link" href="products.php">Cancel editing</a><?php endif; ?>
            </div>
        </form>
    </section>

    <section class="portal-panel portal-inventory-panel">
        <div class="portal-panel-heading">
            <div><p class="portal-eyebrow">LIVE CATALOGUE</p><h2>Inventory</h2></div>
            <span class="portal-inventory-count"><?= count($products) ?> items</span>
        </div>
        <div class="table-wrap portal-inventory-table">
            <table>
                <thead><tr><th scope="col">Product</th><th scope="col">Category</th><th scope="col">Price</th><th scope="col">Stock</th><th scope="col">Status</th><th scope="col"><span class="portal-sr-only">Actions</span></th></tr></thead>
                <tbody>
                <?php foreach ($products as $row): ?>
                    <tr>
                        <th scope="row"><span class="portal-product-cell">
                            <?php $rowImage = sf_image($row['image_path']); ?>
                            <?php if ($rowImage !== ''): ?><img class="portal-product-thumb" src="<?= h('../' . $rowImage) ?>" alt=""><?php else: ?><span class="portal-product-thumb is-empty" aria-hidden="true"></span><?php endif; ?>
                            <span class="portal-product-name"><?= h($row['name']) ?></span>
                        </span></th>
                        <td><?= h($row['category']) ?></td><td>RM <?= h($row['sale_price'] ?? $row['price']) ?></td>
                        <td><?= h($row['stock']) ?></td>
                        <td><span class="portal-status <?= $row['is_active'] ? 'is-active' : 'is-archived' ?>"><?= $row['is_active'] ? 'Active' : 'Archived' ?></span></td>
                        <td class="portal-actions">
                            <a class="portal-text-link" href="?edit=<?= h($row['id']) ?>">Edit</a>
                            <?php if ($row['is_active']): ?>
                                <form method="post" action="products.php">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= h($row['id']) ?>">
                                    <button class="portal-archive-button" name="action" value="archive" aria-label="Archive <?= h($row['name']) ?>">Archive</button>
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
