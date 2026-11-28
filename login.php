<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/onyx-layout.php';

$error = '';
$register = ($_GET['mode'] ?? '') === 'register';
$checkout = ($_GET['next'] ?? '') === 'checkout';
$next = $checkout ? '&next=checkout' : '';
$email = '';
$name = '';

if (is_post()) {
    check_csrf();
    $action = post('action');
    if ($action === 'logout') {
        $_SESSION = [];
        $cookie = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 3600,
            'path' => $cookie['path'],
            'domain' => $cookie['domain'],
            'secure' => $cookie['secure'],
            'httponly' => $cookie['httponly'],
            'samesite' => $cookie['samesite'],
        ]);
        session_destroy();
        redirect('login.php');
    }

    if (isset($_SESSION['user_id'])) {
        redirect($checkout ? 'shop/checkout.php' : 'login.php');
    }

    $email = strtolower(trim(post('email')));
    $name = trim(post('name'));
    $password = post('password');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254
        || strlen($password) > 72 || str_contains($password, "\0")) {
        $error = 'Enter a valid email and password of at most 72 bytes.';
    } elseif ($register) {
        if ($name === '' || strlen($name) > 100 || strlen($password) < 8) {
            $error = 'Enter a name and a password with at least 8 characters.';
        } else {
            try {
                $query = db()->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
                $query->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
                redirect('login.php?registered=1' . $next);
            } catch (PDOException $exception) {
                if (($exception->errorInfo[1] ?? null) !== 1062) {
                    throw $exception;
                }
                $error = 'Could not register with those details.';
            }
        }
    } else {
        $query = db()->prepare('SELECT id, password_hash, role FROM users WHERE email = ?');
        $query->execute([$email]);
        $user = $query->fetch();
        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            unset($_SESSION['csrf'], $_SESSION['order_receipt']);
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['role'] = $user['role'];
            redirect($checkout ? 'shop/checkout.php' : ($user['role'] === 'admin' ? 'admin/products.php' : 'login.php'));
        }
        $error = 'Email or password is incorrect.';
    }
}

page_start($register ? 'Create an account' : 'Sign in');
?>
<?php if (isset($_SESSION['user_id'])): ?>
    <p>You are signed in. <a href="shop/checkout.php">Go to checkout</a>.</p>
<?php else: ?>
    <?php if ($error !== ''): ?><p role="alert"><?= h($error) ?></p><?php endif; ?>
    <?php if (isset($_GET['registered'])): ?><p>Account created. Sign in to continue.</p><?php endif; ?>
    <form method="post" class="fields">
        <?= csrf_field() ?>
        <?php if ($register): ?>
            <label>Name <input name="name" autocomplete="name" maxlength="100" value="<?= h($name) ?>" required></label>
        <?php endif; ?>
        <label>Email <input type="email" name="email" autocomplete="email" maxlength="254" value="<?= h($email) ?>" required></label>
        <label>Password <input type="password" name="password" maxlength="72"
            autocomplete="<?= $register ? 'new-password' : 'current-password' ?>" required></label>
        <button><?= $register ? 'Register' : 'Sign in' ?></button>
    </form>
    <?php if ($register): ?>
        <p><a href="login.php?mode=login<?= h($next) ?>">Sign in</a></p>
    <?php else: ?>
        <p><a href="login.php?mode=register<?= h($next) ?>">Create an account</a></p>
    <?php endif; ?>
<?php endif; ?>
<?php page_end(); ?>
