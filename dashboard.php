<?php
require __DIR__ . '/includes/core.php';
require_login();
$pdo = db(); $role = user()['role'];
function one($sql, $p = []) { $s = db()->prepare($sql); $s->execute($p); return $s->fetchColumn(); }
if ($role === 'customer') {
    $c = customer_id();
    $cards = [['📦', 'My packages', one('SELECT COUNT(*) FROM packages WHERE customer_id=?', [$c])],
              ['⏳', 'In progress', one("SELECT COUNT(*) FROM packages WHERE customer_id=? AND status IN ('pending','assigned','in_transit')", [$c])],
              ['✅', 'Delivered', one("SELECT COUNT(*) FROM packages WHERE customer_id=? AND status='delivered'", [$c])],
              ['💳', 'Paid', money(one("SELECT COALESCE(SUM(p.amount),0) FROM payments p JOIN packages k ON k.id=p.package_id WHERE k.customer_id=? AND p.status='paid'", [$c]))]];
    $rec = $pdo->prepare('SELECT tracking_no,receiver_name,status,created_at FROM packages WHERE customer_id=? ORDER BY id DESC LIMIT 5'); $rec->execute([$c]);
} else {
    $cards = [['📦', 'Packages', one('SELECT COUNT(*) FROM packages')], ['🚚', 'In transit', one("SELECT COUNT(*) FROM packages WHERE status IN ('assigned','in_transit')")],
              ['✅', 'Delivered', one("SELECT COUNT(*) FROM packages WHERE status='delivered'")], ['⏳', 'Pending', one("SELECT COUNT(*) FROM packages WHERE status='pending'")],
              ['👥', 'Customers', one('SELECT COUNT(*) FROM customers')], ['👷', 'Active employees', one("SELECT COUNT(*) FROM employees WHERE status='active'")],
              ['🛻', 'Vehicles available', one("SELECT COUNT(*) FROM vehicles WHERE status='available'")], ['💰', 'Revenue (paid)', money(one("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='paid'"))]];
    $rec = $pdo->query('SELECT tracking_no,receiver_name,status,created_at FROM packages ORDER BY id DESC LIMIT 5');
}
page_start('Dashboard');
echo '<div class="cards">';
foreach ($cards as [$i, $l, $v]) echo '<div class="card stat"><span class="ico">' . $i . '</span><div><b>' . e($v) . '</b><small>' . e($l) . '</small></div></div>';
echo '</div><h2>Recent packages</h2><div class="card tablewrap"><table><thead><tr><th>Tracking No</th><th>Receiver</th><th>Status</th><th>Created</th></tr></thead><tbody>';
foreach ($rec as $r) echo '<tr><td data-label="Tracking No"><a href="track.php?no=' . urlencode($r['tracking_no']) . '">' . e($r['tracking_no']) . '</a></td><td data-label="Receiver">' . e($r['receiver_name']) . '</td><td data-label="Status">' . badge($r['status']) . '</td><td data-label="Created">' . e($r['created_at']) . '</td></tr>';
echo '</tbody></table></div>';
if ($role === 'customer') echo '<p><a class="btn" href="module.php?m=packages&new=1">➕ Send a new package</a></p>';
page_end();
