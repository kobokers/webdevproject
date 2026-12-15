<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/site-layout.php';

$error = '';
$register = ($_GET['mode'] ?? '') === 'register';
$accountImage = $register ? 'sumatra-dark-roast.jpg' : 'hero-coffee.jpg';
$checkout = ($_GET['next'] ?? '') === 'checkout';
$orders = ($_GET['next'] ?? '') === 'orders';
$next = $checkout ? '&next=checkout' : ($orders ? '&next=orders' : '');
$email = '';
$name = '';

if (is_post()) {
    check_csrf();
    $action = post('action');
    if ($action === 'logout') {
        remember_revoke_current();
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
                redirect($checkout ? 'shop/checkout.php' : ($orders ? 'shop/orders.php' : 'login.php'));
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
        } elseif (post('accept_terms') !== '1') {
            $error = 'Please accept the account terms to create your account.';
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
        $connection = db();
        $bucket = hash('sha256', $email . "\0" . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
        $limitQuery = $connection->prepare('SELECT attempts, blocked_until FROM login_rate_limits WHERE bucket_hash = ?');
        $limitQuery->execute([$bucket]);
        $limit = $limitQuery->fetch();
        $isBlocked = $limit && $limit['blocked_until'] !== null && strtotime($limit['blocked_until'] . ' UTC') > time();
        if ($isBlocked) {
            $error = 'Too many sign-in attempts. Wait 15 minutes, then try again.';
        } else {
            $query = $connection->prepare('SELECT id, password_hash, role FROM users WHERE email = ?');
            $query->execute([$email]);
            $user = $query->fetch();
            if ($user && password_verify($password, $user['password_hash'])) {
                $connection->prepare('DELETE FROM login_rate_limits WHERE bucket_hash = ?')->execute([$bucket]);
                session_regenerate_id(true);
                unset($_SESSION['csrf'], $_SESSION['order_receipt']);
                $_SESSION['user_id'] = (int)$user['id'];
                $_SESSION['role'] = $user['role'];
                if (post('remember') === '1') {
                    remember_issue((int)$user['id']);
                } else {
                    remember_revoke_current();
                }
                redirect($checkout ? 'shop/checkout.php' : ($orders ? 'shop/orders.php' : ($user['role'] === 'admin' ? 'admin/products.php' : 'login.php')));
            }

            $connection->beginTransaction();
            try {
                $connection->prepare('INSERT IGNORE INTO login_rate_limits (bucket_hash, attempts, window_started_at) VALUES (?, 0, UTC_TIMESTAMP())')->execute([$bucket]);
                $lock = $connection->prepare('SELECT attempts, window_started_at FROM login_rate_limits WHERE bucket_hash = ? FOR UPDATE');
                $lock->execute([$bucket]);
                $row = $lock->fetch();
                $expired = strtotime($row['window_started_at'] . ' UTC') < time() - 900;
                $attempts = $expired ? 1 : (int)$row['attempts'] + 1;
                $blockedUntil = $attempts >= 5 ? gmdate('Y-m-d H:i:s', time() + 900) : null;
                $update = $connection->prepare('UPDATE login_rate_limits SET attempts = ?, window_started_at = ?, blocked_until = ? WHERE bucket_hash = ?');
                $update->execute([$attempts, $expired ? gmdate('Y-m-d H:i:s') : $row['window_started_at'], $blockedUntil, $bucket]);
                $connection->commit();
            } catch (Throwable $exception) {
                if ($connection->inTransaction()) {
                    $connection->rollBack();
                }
                throw $exception;
            }
            $error = 'Email or password is incorrect.';
        }
    }
}

page_start('Your coffee account', '', false);
?>
<section class="portal-account-layout" aria-label="Coffee / Co. account access">
    <div class="portal-account-photo">
        <img src="assets/images/<?= h($accountImage) ?>" alt="" fetchpriority="high">
        <div class="portal-account-photo-copy">
            <p class="portal-photo-eyebrow">GOOD COFFEE, EVERY DAY</p>
            <h1>Your ritual, all together.</h1>
            <p class="portal-photo-subtitle">Save your favourites, track your orders, and make every cup count.</p>
        </div>
    </div>
    <section class="portal-auth-card" aria-label="Account access">
        <nav class="portal-auth-tabs" role="tablist" aria-label="Choose account action">
            <a id="login-tab" role="tab" aria-controls="account-panel" aria-selected="<?= $register ? 'false' : 'true' ?>" tabindex="<?= $register ? '-1' : '0' ?>" href="login.php?mode=login<?= h($next) ?>"<?= !$register ? ' class="is-current"' : '' ?>>Login</a>
            <a id="register-tab" role="tab" aria-controls="account-panel" aria-selected="<?= $register ? 'true' : 'false' ?>" tabindex="<?= $register ? '0' : '-1' ?>" href="login.php?mode=register<?= h($next) ?>"<?= $register ? ' class="is-current"' : '' ?>>Register</a>
        </nav>
        <div class="portal-auth-content" id="account-panel" role="tabpanel" aria-labelledby="<?= $register ? 'register-tab' : 'login-tab' ?>">
            <?php if ($error !== ''): ?><p class="portal-alert" role="alert"><?= h($error) ?></p><?php endif; ?>
            <?php if (isset($_GET['registered'])): ?><p class="portal-alert portal-alert-success" role="status">Your account is ready. Sign in to continue.</p><?php endif; ?>
            <?php if (isset($_SESSION['user_id'])): ?>
                <h2>You’re signed in</h2>
                <p class="portal-auth-description">Your next coffee order is just a click away.</p>
                <a class="sf-btn sf-btn-dark portal-auth-submit" href="<?= $checkout ? 'shop/checkout.php' : ($orders ? 'shop/orders.php' : 'shop/checkout.php') ?>"><?= $orders ? 'View my orders' : ($checkout ? 'Continue to checkout' : 'Continue shopping') ?> <span aria-hidden="true">→</span></a>
            <?php else: ?>
                <h2><?= $register ? 'Create your account' : 'Welcome back' ?></h2>
                <p class="portal-auth-description"><?= $register ? 'Create an account for your orders and saved coffees.' : 'Sign in to see your orders and saved coffees.' ?></p>
                <form method="post" class="portal-auth-form">
                    <?= csrf_field() ?>
                    <?php if ($register): ?>
                        <div class="portal-field"><label for="account-name">Name</label><input id="account-name" name="name" autocomplete="name" maxlength="100" placeholder="Your full name" value="<?= h($name) ?>" required></div>
                    <?php endif; ?>
                    <div class="portal-field"><label for="account-email">Email</label><input id="account-email" type="email" name="email" autocomplete="email" maxlength="254" placeholder="you@example.com" value="<?= h($email) ?>" required></div>
                    <div class="portal-field">
                        <label for="account-password">Password</label>
                        <div class="portal-password-control">
                            <input id="account-password" type="password" name="password" maxlength="72" placeholder="<?= $register ? 'Create a password' : 'Enter your password' ?>" autocomplete="<?= $register ? 'new-password' : 'current-password' ?>" required>
                            <button class="portal-password-toggle" type="button" aria-controls="account-password" aria-pressed="false">Show</button>
                        </div>
                    </div>
                    <?php if ($register): ?>
                        <div class="portal-field">
                            <label for="account-confirm-password">Confirm password</label>
                            <div class="portal-password-control">
                                <input id="account-confirm-password" type="password" name="confirm_password" maxlength="72" placeholder="Re-enter your password" autocomplete="new-password" required>
                                <button class="portal-password-toggle" type="button" aria-controls="account-confirm-password" aria-pressed="false">Show</button>
                            </div>
                        </div>
                        <p class="portal-password-hint">Use at least 8 characters for your password.</p>
                        <label class="portal-check-row portal-terms-row" for="accept-terms"><input id="accept-terms" type="checkbox" name="accept_terms" value="1" required> <span>I agree to the Coffee / Co. account terms.</span></label>
                    <?php else: ?>
                        <div class="portal-account-options">
                            <label class="portal-check-row" for="remember-me"><input id="remember-me" type="checkbox" name="remember" value="1"> <span>Remember me</span></label>
                            <a href="contact.php">Need help signing in? Contact us</a>
                        </div>
                    <?php endif; ?>
                    <button class="sf-btn sf-btn-dark portal-auth-submit" type="submit"><?= $register ? 'Create account' : 'Sign in' ?> <span aria-hidden="true">→</span></button>
                </form>
                <?php if (!$register): ?><p class="portal-auth-switch">New here? <a href="login.php?mode=register<?= h($next) ?>">Create an account</a></p><?php endif; ?>
            <?php endif; ?>
        </div>
    </section>
</section>
<script>
document.querySelectorAll('.portal-password-toggle').forEach(function (toggle) {
    toggle.addEventListener('click', function () {
        var password = document.getElementById(toggle.getAttribute('aria-controls'));
        var visible = password.type === 'password';
        password.type = visible ? 'text' : 'password';
        toggle.textContent = visible ? 'Hide' : 'Show';
        toggle.setAttribute('aria-pressed', visible ? 'true' : 'false');
    });
});
document.querySelectorAll('.portal-auth-tabs [role="tab"]').forEach(function (tab, index, tabs) {
    tab.addEventListener('keydown', function (event) {
        var destination = null;
        if (event.key === 'ArrowRight' || event.key === 'ArrowLeft') {
            destination = tabs[(index + (event.key === 'ArrowRight' ? 1 : tabs.length - 1)) % tabs.length];
        } else if (event.key === 'Home') {
            destination = tabs[0];
        } else if (event.key === 'End') {
            destination = tabs[tabs.length - 1];
        }
        if (destination) {
            event.preventDefault();
            window.location.href = destination.href;
        }
    });
});
</script>
<?php page_end(true); ?>
