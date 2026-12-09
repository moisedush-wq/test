<?php
require __DIR__ . '/includes/core.php';
require_role('admin');
$pdo = db();
$exports = [
  'packages' => 'SELECT p.tracking_no,c.full_name customer,p.receiver_name,p.receiver_address,p.weight_kg,p.price,p.status,p.created_at FROM packages p JOIN customers c ON c.id=p.customer_id ORDER BY p.id',
  'payments' => 'SELECT k.tracking_no,y.amount,y.method,y.status,y.paid_at FROM payments y JOIN packages k ON k.id=y.package_id ORDER BY y.id',
  'deliveries' => 'SELECT p.tracking_no,e.full_name employee,v.plate_no vehicle,d.status,d.scheduled_date,d.delivered_at FROM deliveries d JOIN packages p ON p.id=d.package_id JOIN employees e ON e.id=d.employee_id LEFT JOIN vehicles v ON v.id=d.vehicle_id ORDER BY d.id',
];
if (isset($_GET['export'])) {
    if (!isset($exports[$_GET['export']])) { http_response_code(404); exit('Unknown report'); }
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="' . $_GET['export'] . '_' . date('Ymd') . '.csv"');
    $o = fopen('php://output', 'w'); $first = true;
    foreach ($pdo->query($exports[$_GET['export']]) as $r) {
        if ($first) { fputcsv($o, array_keys($r)); $first = false; }
        fputcsv($o, array_map(function ($v) { return preg_match('/^[=+\-@]/', (string)$v) ? "'" . $v : $v; }, $r));  // blocks CSV formula injection
    }
    fclose($o); exit;
}
$byStatus = $pdo->query('SELECT status,COUNT(*) n FROM packages GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
$perEmp = $pdo->query("SELECT e.full_name,COUNT(d.id) total,SUM(d.status='delivered') done FROM employees e LEFT JOIN deliveries d ON d.employee_id=e.id GROUP BY e.id ORDER BY total DESC")->fetchAll();
$monthly = $pdo->query("SELECT DATE_FORMAT(paid_at,'%Y-%m') m,SUM(amount) total FROM payments WHERE status='paid' GROUP BY m ORDER BY m DESC LIMIT 12")->fetchAll();
$max = max(1, ...array_values($byStatus ?: [1]));
page_start('Reports');
echo '<div class="bar"><span class="muted">Export:</span><span>';
foreach (array_keys($exports) as $x) echo '<a class="btn sm out" href="reports.php?export=' . $x . '">⬇ ' . ucfirst($x) . ' CSV</a> ';
echo '</span><button class="btn" data-print>🖨 Print</button></div><div class="grid2"><div class="card"><h2>Packages by status</h2>';
foreach ($byStatus as $s => $n) echo '<div class="barrow"><span>' . badge($s) . '</span><div class="track"><div style="width:' . round($n / $max * 100) . '%"></div></div><b>' . (int)$n . '</b></div>';
echo '</div><div class="card"><h2>Revenue by month (paid)</h2><table><tr><th>Month</th><th>Total</th></tr>';
foreach ($monthly as $r) echo '<tr><td>' . e($r['m']) . '</td><td>' . e(money($r['total'])) . '</td></tr>';
if (!$monthly) echo '<tr><td colspan="2" class="empty">No paid payments yet.</td></tr>';
echo '</table></div></div><div class="card tablewrap"><h2>Employee performance</h2><table><tr><th>Employee</th><th>Deliveries</th><th>Completed</th></tr>';
foreach ($perEmp as $r) echo '<tr><td>' . e($r['full_name']) . '</td><td>' . (int)$r['total'] . '</td><td>' . (int)$r['done'] . '</td></tr>';
echo '</table></div>';
page_end();
