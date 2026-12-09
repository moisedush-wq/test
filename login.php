<?php
require __DIR__ . '/includes/core.php';
if (user()) { header('Location: dashboard.php'); exit; }
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = trim($_POST['email'] ?? ''); $pw = (string)($_POST['password'] ?? '');
    if (($_SESSION['lock'] ?? 0) > time()) $err = 'Too many failed attempts. Wait a minute and try again.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $pw === '') $err = 'Enter a valid email and password.';
    else {
        $s = db()->prepare('SELECT * FROM users WHERE email=?'); $s->execute([$email]); $u = $s->fetch();
        $ok = password_verify($pw, $u['password_hash'] ?? '$2y$10$abcdefghijklmnopqrstuuYfFq0bQ3dQ0x6vZ1p1u1Y1u1Y1u1Y1u');
        if ($u && $ok) { unset($_SESSION['fails']); login_user($u); header('Location: dashboard.php'); exit; }
        $_SESSION['fails'] = ($_SESSION['fails'] ?? 0) + 1;
        if ($_SESSION['fails'] >= 5) { $_SESSION['lock'] = time() + 60; $_SESSION['fails'] = 0; }
        $err = 'Wrong email or password.';
    }
}
page_start('Login', false);
?>
<div class="card authbox"><h2>🔐 Login</h2>
<?php if ($err) echo '<div class="alert err">' . e($err) . '</div>'; ?>
<form method="post"><?= csrf_field() ?>
<label>Email<input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>"></label>
<label>Password<input type="password" name="password" required></label>
<button class="btn block">Login</button></form>
<p class="muted">No account? <a href="register.php">Register as a customer</a></p></div>
<?php page_end();
