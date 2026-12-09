<?php
require __DIR__ . '/includes/core.php';
require_role('admin');
$pdo = db(); $err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['action'] ?? '') === 'delete') {
        $id = (int)$_POST['id'];
        if ($id === user()['id']) flash('You cannot delete your own account.', 'err');
        else { $pdo->prepare('DELETE FROM users WHERE id=?')->execute([$id]); flash('User deleted.'); }
        header('Location: users.php'); exit;
    }
    $n = trim($_POST['full_name'] ?? ''); $em = trim($_POST['email'] ?? ''); $pw = (string)($_POST['password'] ?? ''); $ro = $_POST['role'] ?? '';
    if ($n === '' || slen($n) > 100) $err[] = 'Full name is required.';
    if (!filter_var($em, FILTER_VALIDATE_EMAIL)) $err[] = 'Enter a valid email.';
    if (!strong_password($pw)) $err[] = 'Password must be at least 8 characters with letters and numbers.';
    if (!in_array($ro, ['admin', 'employee', 'customer'], true)) $err[] = 'Choose a valid role.';
    if (!$err) {
        try { $pdo->prepare('INSERT INTO users (full_name,email,password_hash,role) VALUES (?,?,?,?)')->execute([$n, $em, password_hash($pw, PASSWORD_DEFAULT), $ro]); flash('User created.'); header('Location: users.php'); exit; }
        catch (PDOException $ex) { $err[] = $ex->getCode() === '23000' ? 'This email already exists.' : 'Database error.'; }
    }
}
page_start('Users & Access');
foreach ($err as $x) echo '<div class="alert err">' . e($x) . '</div>';
?>
<form method="post" class="card form" novalidate><?= csrf_field() ?><h2>Create user</h2><div class="grid2">
<label>Full name<input name="full_name" maxlength="100"></label><label>Email<input type="email" name="email" maxlength="150"></label>
<label>Password<input type="password" name="password"></label>
<label>Role<select name="role"><option value="employee">employee</option><option value="admin">admin</option><option value="customer">customer</option></select></label></div>
<div class="actions"><button class="btn">➕ Create user</button></div></form>
<div class="card tablewrap"><table><thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Created</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($pdo->query('SELECT id,full_name,email,role,created_at FROM users ORDER BY id') as $u): ?>
<tr><td data-label="ID"><?= (int)$u['id'] ?></td><td data-label="Name"><?= e($u['full_name']) ?></td><td data-label="Email"><?= e($u['email']) ?></td><td data-label="Role"><?= badge($u['role']) ?></td><td data-label="Created"><?= e($u['created_at']) ?></td>
<td class="act"><?php if ($u['id'] != user()['id']): ?><form method="post" class="inline" data-confirm="Delete this user?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><button class="btn sm danger">Delete</button></form><?php else: ?><span class="muted">(you)</span><?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table></div>
<?php page_end();
