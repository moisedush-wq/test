<?php
// SETUP CHECK - open http://localhost/fast-courier/check.php  (DELETE this file when everything works)
header('Content-Type: text/plain; charset=utf-8');
echo "FAST COURIER setup check\n------------------------\n";
echo 'PHP version : ' . PHP_VERSION . (version_compare(PHP_VERSION, '7.3.0', '>=') ? "  -> OK\n" : "  -> TOO OLD (need 7.3 or newer)\n");
echo 'pdo_mysql   : ' . (extension_loaded('pdo_mysql') ? "OK\n" : "MISSING - remove the ; before extension=pdo_mysql in php.ini\n");
try {
    require __DIR__ . '/includes/core.php';
    $n = db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
    echo "Database    : OK ($n users found)\n";
} catch (Throwable $e) {
    $m = $e->getMessage();
    if (strpos($m, 'Unknown database') !== false || strpos($m, "doesn't exist") !== false) echo "Database    : NOT IMPORTED - import database/fast_courier.sql in phpMyAdmin\n";
    elseif (strpos($m, 'Access denied') !== false) echo "Database    : WRONG USER/PASSWORD - check DB_USER and DB_PASS in config/config.php\n";
    else echo "Database    : CANNOT CONNECT - start MySQL in the XAMPP Control Panel\n";
}
echo "\nIf all lines say OK, open index.php. Then delete check.php.\n";
