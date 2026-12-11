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
    $confirmPassword = post('confirm_password');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254
        || strlen($password) > 72 || str_contains($password, "\0")) {
        $error = 'Enter a valid email and password of at most 72 bytes.';
    } elseif ($register) {
        if ($name === '' || strlen($name) > 100) {
            $error = 'Enter your name using no more than 100 characters.';
        } elseif (strlen($password) < 8) {
            $error = 'Use at least 8 characters for your password.';
        } elseif (!hash_equals($password, $confirmPassword)) {
            $error = 'The passwords do not match.';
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

page_start('Your coffee account');
?>
<div class="akmal-account-intro">
    <p class="akmal-account-kicker"><span class="akmal-bean" aria-hidden="true"></span> COFFEE, YOUR WAY</p>
    <p class="akmal-page-lede">Save your favourites, track your orders, and find your next favourite roast.</p>
</div>
<section class="akmal-account-layout" aria-label="Coffee / Co. account">
    <aside class="akmal-account-story">
        <div class="akmal-story-content">
            <p class="akmal-story-eyebrow">BETTER BEANS. BETTER MORNINGS.</p>
            <h2>Make room for a better morning.</h2>
            <p>Find the roasts you love, keep your orders close, and make every cup feel like yours.</p>
            <div class="akmal-story-signoff"><span aria-hidden="true">✳</span> Thoughtfully sourced. Freshly roasted.</div>
        </div>
    </aside>
    <div class="akmal-account-form-side">
        <section class="akmal-auth-card" aria-label="Account access">
            <nav class="akmal-auth-tabs" aria-label="Choose account action">
                <a href="login.php?mode=login<?= h($next) ?>"<?= !$register ? ' class="is-current" aria-current="page"' : '' ?>>Login</a>
                <a href="login.php?mode=register<?= h($next) ?>"<?= $register ? ' class="is-current" aria-current="page"' : '' ?>>Register</a>
            </nav>
            <div class="akmal-auth-content">
                <?php if ($error !== ''): ?><p class="akmal-alert" role="alert"><?= h($error) ?></p><?php endif; ?>
                <?php if (isset($_GET['registered'])): ?><p class="akmal-alert akmal-alert-success" role="status">Your account is ready. Sign in to continue.</p><?php endif; ?>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <h2>You’re signed in</h2>
                    <p class="akmal-signed-in">Your next coffee order is just a click away.</p>
                    <a class="akmal-button" href="shop/checkout.php">Continue to checkout <span aria-hidden="true">→</span></a>
                <?php else: ?>
                    <h2><?= $register ? 'Create your account' : 'Welcome back' ?></h2>
                    <form method="post" class="akmal-auth-form">
                        <?= csrf_field() ?>
                        <?php if ($register): ?>
                            <label>Full name <input name="name" autocomplete="name" maxlength="100" placeholder="Your full name" value="<?= h($name) ?>" required></label>
                        <?php endif; ?>
                        <label>Email <input type="email" name="email" autocomplete="email" maxlength="254" placeholder="you@example.com" value="<?= h($email) ?>" required></label>
                        <label>Password <input type="password" name="password" maxlength="72" placeholder="<?= $register ? 'Create a password' : 'Enter your password' ?>"
                            autocomplete="<?= $register ? 'new-password' : 'current-password' ?>" required></label>
                        <?php if ($register): ?>
                            <label>Confirm password <input type="password" name="confirm_password" maxlength="72" placeholder="Re-enter your password" autocomplete="new-password" required></label>
                            <p class="akmal-password-hint">Use at least 8 characters for your password.</p>
                        <?php endif; ?>
                        <button class="akmal-button"><?= $register ? 'Create account' : 'Sign in' ?><span aria-hidden="true">→</span></button>
                    </form>
                <?php endif; ?>
            </div>
        </section>
        <p class="akmal-account-reassurance"><span aria-hidden="true">✓</span> Your details stay private and secure.</p>
    </div>
</section>
<?php page_end(true); ?>
