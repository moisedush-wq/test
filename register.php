<?php
require __DIR__ . '/includes/core.php';
if (user()) { header('Location: dashboard.php'); exit; }
$err = []; $in = $_POST;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($in['full_name'] ?? ''); $email = trim($in['email'] ?? ''); $phone = trim($in['phone'] ?? ''); $addr = trim($in['address'] ?? '');
    $pw = (string)($in['password'] ?? '');
    if ($name === '' || slen($name) > 100) $err[] = 'Full name is required (max 100 characters).';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err[] = 'Enter a valid email address.';
    if (!preg_match('/^[0-9+\s-]{7,20}$/', $phone)) $err[] = 'Enter a valid phone number.';
    if ($addr === '' || slen($addr) > 255) $err[] = 'Address is required.';
    if (!strong_password($pw)) $err[] = 'Password must be at least 8 characters with letters and numbers.';
    if ($pw !== ($in['confirm'] ?? '')) $err[] = 'Passwords do not match.';
    if (!$err) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $pdo->prepare("INSERT INTO users (full_name,email,password_hash,role) VALUES (?,?,?, 'customer')")->execute([$name, $email, password_hash($pw, PASSWORD_DEFAULT)]);
            $uid = (int)$pdo->lastInsertId();
            $pdo->prepare('INSERT INTO customers (user_id,full_name,email,phone,address) VALUES (?,?,?,?,?)')->execute([$uid, $name, $email, $phone, $addr]);
            $pdo->commit(); flash('Account created. You can now log in.'); header('Location: login.php'); exit;
        } catch (PDOException $ex) {
            $pdo->rollBack(); $err[] = $ex->getCode() === '23000' ? 'This email is already registered.' : 'Database error. Please try again.';
        }
    }
}
page_start('Register', false);
?>
<div class="card authbox"><h2>📝 Create customer account</h2>
<?php foreach ($err as $x) echo '<div class="alert err">' . e($x) . '</div>'; ?>
<form method="post" novalidate><?= csrf_field() ?>
<label>Full name<input name="full_name" maxlength="100" value="<?= e($in['full_name'] ?? '') ?>"></label>
<label>Email<input type="email" name="email" maxlength="150" value="<?= e($in['email'] ?? '') ?>"></label>
<label>Phone<input name="phone" maxlength="20" value="<?= e($in['phone'] ?? '') ?>"></label>
<label>Address<input name="address" maxlength="255" value="<?= e($in['address'] ?? '') ?>"></label>
<label>Password<input type="password" name="password"></label>
<label>Confirm password<input type="password" name="confirm"></label>
<button class="btn block">Register</button></form>
<p class="muted">Already registered? <a href="login.php">Login</a></p></div>
<?php page_end();
