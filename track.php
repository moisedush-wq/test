<?php
require __DIR__ . '/includes/core.php';
$no = trim($_GET['no'] ?? ''); $pkg = null;
if ($no !== '') {
    $s = db()->prepare('SELECT p.tracking_no,p.status,p.created_at,p.receiver_address,d.status dstatus,d.delivered_at FROM packages p LEFT JOIN deliveries d ON d.package_id=p.id WHERE p.tracking_no=? ORDER BY d.id DESC LIMIT 1');
    $s->execute([$no]); $pkg = $s->fetch();
}
page_start('Track Package', (bool)user());
?>
<div class="card"><form method="get" class="search"><input name="no" value="<?= e($no) ?>" placeholder="Enter tracking number e.g. FC-DEMO0001" required><button class="btn">🔎 Track</button></form></div>
<?php if ($no !== '' && !$pkg) echo '<div class="alert err">No package found with that tracking number.</div>';
if ($pkg):
    $steps = ['pending' => 'Order received', 'assigned' => 'Courier assigned', 'in_transit' => 'On the way', 'delivered' => 'Delivered'];
    $idx = array_search($pkg['status'], array_keys($steps)); ?>
<div class="card"><h2>Package <?= e($pkg['tracking_no']) ?> <?= badge($pkg['status']) ?></h2>
<?php if ($pkg['status'] === 'cancelled') echo '<div class="alert err">This package was cancelled.</div>'; else { ?>
<ol class="steps"><?php $i = 0; foreach ($steps as $k => $l) { echo '<li class="' . ($i <= $idx ? 'done' : '') . '"><i>' . ($i <= $idx ? '✔' : $i + 1) . '</i>' . e($l) . '</li>'; $i++; } ?></ol><?php } ?>
<p class="muted">Ordered: <?= e($pkg['created_at']) ?><?= $pkg['delivered_at'] ? ' · Delivered: ' . e($pkg['delivered_at']) : '' ?></p></div>
<?php endif; page_end();
