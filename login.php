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
<p class="akmal-page-lede">Your coffee routine, saved orders, and favourite roasts in one place.</p>
<section class="akmal-auth-layout" aria-label="Account access">
    <div class="akmal-auth-story">
        <p class="akmal-eyebrow"><?= $register ? 'A BETTER CUP STARTS HERE' : 'GOOD TO SEE YOU AGAIN' ?></p>
        <h2><?= $register ? 'Make every morning yours.' : 'Your next great cup is waiting.' ?></h2>
        <p><?= $register ? 'Create an account to keep your orders and coffee picks together.' : 'Sign in to pick up where your daily ritual left off.' ?></p>
        <span class="akmal-auth-note">Freshly roasted. Thoughtfully sourced. Made for your everyday.</span>
    </div>
    <div class="akmal-auth-panel">
        <p class="akmal-eyebrow"><?= $register ? 'JOIN COFFEE / CO.' : 'YOUR ACCOUNT' ?></p>
        <?php if ($error !== ''): ?><p class="akmal-alert" role="alert"><?= h($error) ?></p><?php endif; ?>
        <?php if (isset($_GET['registered'])): ?><p class="akmal-alert akmal-alert-success" role="status">Your account is ready. Sign in to continue.</p><?php endif; ?>
        <?php if (isset($_SESSION['user_id'])): ?>
            <p class="akmal-signed-in">You’re signed in. Your next coffee order is just a click away.</p>
            <a class="akmal-button" href="shop/checkout.php">Continue to checkout <span aria-hidden="true">→</span></a>
        <?php else: ?>
            <form method="post" class="akmal-auth-form">
                <?= csrf_field() ?>
                <?php if ($register): ?>
                    <label>Name <input name="name" autocomplete="name" maxlength="100" value="<?= h($name) ?>" required></label>
                <?php endif; ?>
                <label>Email address <input type="email" name="email" autocomplete="email" maxlength="254" value="<?= h($email) ?>" required></label>
                <label>Password <input type="password" name="password" maxlength="72"
                    autocomplete="<?= $register ? 'new-password' : 'current-password' ?>" required></label>
                <button class="akmal-button"><?= $register ? 'Create account' : 'Sign in' ?><span aria-hidden="true">→</span></button>
            </form>
            <p class="akmal-auth-switch">
                <?php if ($register): ?>Already have an account? <a href="login.php?mode=login<?= h($next) ?>">Sign in</a>
                <?php else: ?>New to Coffee / Co.? <a href="login.php?mode=register<?= h($next) ?>">Create an account</a><?php endif; ?>
            </p>
        <?php endif; ?>
    </div>
</section>
<?php page_end(); ?>
