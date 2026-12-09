<?php
require __DIR__ . '/includes/core.php';
require_login();
$mods = require __DIR__ . '/includes/modules.php';
$m = $_GET['m'] ?? '';
if (!isset($mods[$m])) { http_response_code(404); exit('Module not found'); }
$M = $mods[$m]; $role = user()['role']; $perm = $M['perm'][$role] ?? '';
if ($perm === '') { http_response_code(403); exit('403 - Access denied'); }
$pdo = db(); $isCust = ($role === 'customer'); $self = 'module.php?m=' . $m;

$fields = $M['fields'];
if ($isCust) foreach ($M['cust_hide'] ?? [] as $h) unset($fields[$h]);
$opts = [];   // dropdown choices per field
foreach ($fields as $k => $f) {
    if (!isset($f[3])) continue;
    $opts[$k] = is_string($f[3]) ? $pdo->query($f[3])->fetchAll(PDO::FETCH_KEY_PAIR) : array_combine($f[3], $f[3]);
}

function validate(array $fields, array $opts, array $in, array &$err): array {
    $d = [];
    foreach ($fields as $k => $f) {
        [$label, $type, $req] = $f; $v = trim((string)($in[$k] ?? ''));
        if ($v === '') { if ($req) $err[] = "$label is required."; $d[$k] = null; continue; }
        if (slen($v) > ($type === 'textarea' ? 1000 : 255)) $err[] = "$label is too long.";
        switch ($type) {
            case 'email': if (!filter_var($v, FILTER_VALIDATE_EMAIL)) $err[] = "$label must be a valid email."; break;
            case 'number': if (!is_numeric($v) || $v < 0 || $v > 99999999) $err[] = "$label must be a positive number."; break;
            case 'tel': if (!preg_match('/^[0-9+\s-]{7,20}$/', $v)) $err[] = "$label must be a valid phone number."; break;
            case 'date': $dt = DateTime::createFromFormat('Y-m-d', $v); if (!$dt || $dt->format('Y-m-d') !== $v) $err[] = "$label must be a valid date."; break;
            case 'select': if (!array_key_exists($v, $opts[$k] ?? [])) $err[] = "$label has an invalid choice."; break;
        }
        $d[$k] = $v;
    }
    return $d;
}

// ---------- POST actions: save / delete ----------
$errors = []; $old = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    if (($_POST['action'] ?? '') === 'delete') {
        if (!has($perm, 'd')) { http_response_code(403); exit('403 - Access denied'); }
        try { $pdo->prepare("DELETE FROM {$M['table']} WHERE id=?")->execute([$id]); flash('Record deleted.'); }
        catch (PDOException $ex) { flash('Cannot delete: this record is used by other records.', 'err'); }
        header("Location: $self"); exit;
    }
    if (!has($perm, $id ? 'u' : 'c')) { http_response_code(403); exit('403 - Access denied'); }
    $d = validate($fields, $opts, $_POST, $errors); $old = $_POST;
    foreach ($M['defaults'] ?? [] as $k => $v) if (array_key_exists($k, $d) && $d[$k] === null) $d[$k] = $v;
    if (!$errors) {
        if ($isCust && !empty($M['own'])) $d['customer_id'] = customer_id();
        if (!$id && isset($M['gen'])) $d += ($M['gen'])();
        try {
            $pdo->beginTransaction();
            if ($id) {
                $set = implode(',', array_map(function ($c) { return "$c=?"; }, array_keys($d)));
                $pdo->prepare("UPDATE {$M['table']} SET $set WHERE id=?")->execute(array_merge(array_values($d), [$id]));
            } else {
                $pdo->prepare("INSERT INTO {$M['table']} (" . implode(',', array_keys($d)) . ') VALUES (' . implode(',', array_fill(0, count($d), '?')) . ')')->execute(array_values($d));
                $id = (int)$pdo->lastInsertId();
            }
            if (isset($M['after'])) ($M['after'])($pdo, $id);
            $pdo->commit(); flash('Saved successfully.'); header("Location: $self"); exit;
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = $ex->getCode() === '23000' ? 'This value already exists or refers to a record that does not exist.' : 'Database error. Please try again.';
            if (DEBUG) $errors[] = $ex->getMessage();
        }
    }
}

// ---------- Form view ----------
$editing = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
if (isset($_GET['new']) || $editing || $errors) {
    $eid = $editing ?: (int)($_POST['id'] ?? 0);
    if (!has($perm, $eid ? 'u' : 'c')) { http_response_code(403); exit('403 - Access denied'); }
    if ($eid && !$old) { $s = $pdo->prepare("SELECT * FROM {$M['table']} WHERE id=?"); $s->execute([$eid]); $old = $s->fetch() ?: []; if (!$old) { http_response_code(404); exit('Record not found'); } }
    page_start(($eid ? 'Edit ' : 'New ') . rtrim($M['title'], 's'));
    foreach ($errors as $er) echo '<div class="alert err">' . e($er) . '</div>';
    echo '<form method="post" class="card form" novalidate>' . csrf_field() . '<input type="hidden" name="id" value="' . $eid . '"><div class="grid2">';
    foreach ($fields as $k => [$label, $type, $req]) {
        $val = $old[$k] ?? ''; echo '<label' . ($type === 'textarea' ? ' class="full"' : '') . '>' . e($label) . ($req ? ' *' : '');
        if (isset($opts[$k])) {
            echo '<select name="' . $k . '"><option value="">-- choose --</option>';
            foreach ($opts[$k] as $ov => $ol) echo '<option value="' . e($ov) . '"' . ((string)$val === (string)$ov ? ' selected' : '') . '>' . e(str_replace('_', ' ', $ol)) . '</option>';
            echo '</select>';
        } elseif ($type === 'textarea') echo '<textarea name="' . $k . '" rows="3" maxlength="1000">' . e($val) . '</textarea>';
        else echo '<input name="' . $k . '" type="' . ($type === 'number' ? 'number' : ($type === 'date' ? 'date' : ($type === 'email' ? 'email' : 'text'))) . '"' . ($type === 'number' ? ' step="0.01" min="0"' : '') . ' value="' . e($val) . '" maxlength="255">';
        echo '</label>';
    }
    echo '</div><div class="actions"><button class="btn" type="submit" name="action" value="save">💾 Save</button><a class="btn out" href="' . $self . '">Cancel</a></div></form>';
    page_end(); exit;
}

// ---------- List view ----------
$q = trim($_GET['q'] ?? ''); $cols = array_keys($M['list']);
$sql = 'SELECT * FROM (' . $M['sql'] . ') x WHERE 1=1'; $p = [];
if ($isCust && !empty($M['own'])) { $sql .= ' AND x.customer_id=?'; $p[] = customer_id(); }
if ($q !== '') { $sql .= " AND CONCAT_WS(' '," . implode(',', array_map(function ($c) { return "x.$c"; }, $cols)) . ') LIKE ?'; $p[] = "%$q%"; }
$st = $pdo->prepare($sql . ' ORDER BY x.id DESC LIMIT 200'); $st->execute($p); $rows = $st->fetchAll();

page_start($M['title']);
echo '<div class="bar"><form method="get" class="search"><input type="hidden" name="m" value="' . e($m) . '"><input name="q" value="' . e($q) . '" placeholder="Search ' . e(strtolower($M['title'])) . '..."><button class="btn">Search</button></form>';
if (has($perm, 'c')) echo '<a class="btn" href="' . $self . '&new=1">➕ Add new</a>';
echo '</div><div class="card tablewrap"><table><thead><tr>';
foreach ($M['list'] as $l) echo '<th>' . e($l) . '</th>';
echo '<th>Actions</th></tr></thead><tbody>';
foreach ($rows as $r) {
    echo '<tr>';
    foreach ($M['list'] as $k => $l) {
        $v = $r[$k];
        echo '<td data-label="' . e($l) . '">' . ($k === 'status' ? badge($v) : (in_array($k, ['price', 'amount', 'salary']) && $v !== null ? e(money($v)) : e($v))) . '</td>';
    }
    echo '<td class="act">';
    if ($m === 'packages') echo '<a class="btn sm out" href="track.php?no=' . urlencode($r['tracking_no']) . '">Track</a> ';
    if (has($perm, 'u')) echo '<a class="btn sm" href="' . $self . '&edit=' . (int)$r['id'] . '">Edit</a> ';
    if (has($perm, 'd')) echo '<form method="post" class="inline" data-confirm="Delete this record?">' . csrf_field() . '<input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="' . (int)$r['id'] . '"><button class="btn sm danger">Delete</button></form>';
    echo '</td></tr>';
}
if (!$rows) echo '<tr><td colspan="' . (count($cols) + 1) . '" class="empty">No records found.</td></tr>';
echo '</tbody></table></div>';
page_end();
