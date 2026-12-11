<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/onyx-layout.php';

$error = '';
$register = ($_GET['mode'] ?? '') === 'register';
$accountImage = $register ? 'sumatra-dark-roast.jpg' : 'hero-coffee.jpg';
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

page_start('Your coffee account', '', false);
?>
<section class="akmal-account-layout" aria-label="Coffee / Co. account access">
    <div class="akmal-account-photo">
        <img src="assets/images/<?= h($accountImage) ?>" alt="" fetchpriority="high">
        <div class="akmal-account-photo-copy">
            <p class="akmal-photo-eyebrow">GOOD COFFEE, EVERY DAY</p>
            <h1>Your ritual, all together.</h1>
            <p class="akmal-photo-subtitle">Save your favourites, track your orders, and make every cup count.</p>
        </div>
    </div>
    <section class="akmal-auth-card" aria-label="Account access">
        <nav class="akmal-auth-tabs" role="tablist" aria-label="Choose account action">
            <a id="login-tab" role="tab" aria-controls="account-panel" aria-selected="<?= $register ? 'false' : 'true' ?>" tabindex="<?= $register ? '-1' : '0' ?>" href="login.php?mode=login<?= h($next) ?>"<?= !$register ? ' class="is-current"' : '' ?>>Login</a>
            <a id="register-tab" role="tab" aria-controls="account-panel" aria-selected="<?= $register ? 'true' : 'false' ?>" tabindex="<?= $register ? '0' : '-1' ?>" href="login.php?mode=register<?= h($next) ?>"<?= $register ? ' class="is-current"' : '' ?>>Register</a>
        </nav>
        <div class="akmal-auth-content" id="account-panel" role="tabpanel" aria-labelledby="<?= $register ? 'register-tab' : 'login-tab' ?>">
            <?php if ($error !== ''): ?><p class="akmal-alert" role="alert"><?= h($error) ?></p><?php endif; ?>
            <?php if (isset($_GET['registered'])): ?><p class="akmal-alert akmal-alert-success" role="status">Your account is ready. Sign in to continue.</p><?php endif; ?>
            <?php if (isset($_SESSION['user_id'])): ?>
                <h2>You’re signed in</h2>
                <p class="akmal-auth-description">Your next coffee order is just a click away.</p>
                <a class="sf-btn sf-btn-dark akmal-auth-submit" href="shop/checkout.php">Continue to checkout <span aria-hidden="true">→</span></a>
            <?php else: ?>
                <h2><?= $register ? 'Create your account' : 'Welcome back' ?></h2>
                <p class="akmal-auth-description"><?= $register ? 'Create an account for your orders and saved coffees.' : 'Sign in to see your orders and saved coffees.' ?></p>
                <form method="post" class="akmal-auth-form">
                    <?= csrf_field() ?>
                    <?php if ($register): ?>
                        <div class="akmal-field"><label for="account-name">Name</label><input id="account-name" name="name" autocomplete="name" maxlength="100" placeholder="Your full name" value="<?= h($name) ?>" required></div>
                    <?php endif; ?>
                    <div class="akmal-field"><label for="account-email">Email</label><input id="account-email" type="email" name="email" autocomplete="email" maxlength="254" placeholder="you@example.com" value="<?= h($email) ?>" required></div>
                    <div class="akmal-field">
                        <label for="account-password">Password</label>
                        <div class="akmal-password-control">
                            <input id="account-password" type="password" name="password" maxlength="72" placeholder="<?= $register ? 'Create a password' : 'Enter your password' ?>" autocomplete="<?= $register ? 'new-password' : 'current-password' ?>" required>
                            <button class="akmal-password-toggle" type="button" aria-controls="account-password" aria-pressed="false">Show</button>
                        </div>
                    </div>
                    <?php if ($register): ?>
                        <div class="akmal-field">
                            <label for="account-confirm-password">Confirm password</label>
                            <div class="akmal-password-control">
                                <input id="account-confirm-password" type="password" name="confirm_password" maxlength="72" placeholder="Re-enter your password" autocomplete="new-password" required>
                                <button class="akmal-password-toggle" type="button" aria-controls="account-confirm-password" aria-pressed="false">Show</button>
                            </div>
                        </div>
                        <p class="akmal-password-hint">Use at least 8 characters for your password.</p>
                        <label class="akmal-check-row akmal-terms-row" for="accept-terms"><input id="accept-terms" type="checkbox" name="accept_terms" value="1" required> <span>I agree to the Coffee / Co. account terms.</span></label>
                    <?php else: ?>
                        <div class="akmal-account-options">
                            <label class="akmal-check-row" for="remember-me"><input id="remember-me" type="checkbox" name="remember" value="1"> <span>Remember me</span></label>
                            <a href="contact.php">Forgot password?</a>
                        </div>
                    <?php endif; ?>
                    <button class="sf-btn sf-btn-dark akmal-auth-submit" type="submit"><?= $register ? 'Create account' : 'Sign in' ?> <span aria-hidden="true">→</span></button>
                </form>
                <?php if (!$register): ?><p class="akmal-auth-switch">New here? <a href="login.php?mode=register<?= h($next) ?>">Create an account</a></p><?php endif; ?>
            <?php endif; ?>
        </div>
    </section>
</section>
<script>
document.querySelectorAll('.akmal-password-toggle').forEach(function (toggle) {
    toggle.addEventListener('click', function () {
        var password = document.getElementById(toggle.getAttribute('aria-controls'));
        var visible = password.type === 'password';
        password.type = visible ? 'text' : 'password';
        toggle.textContent = visible ? 'Hide' : 'Show';
        toggle.setAttribute('aria-pressed', visible ? 'true' : 'false');
    });
});
document.querySelectorAll('.akmal-auth-tabs [role="tab"]').forEach(function (tab, index, tabs) {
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
