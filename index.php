<?php
require __DIR__ . '/includes/core.php';
page_start('Home', false);
?>
<div class="hero"><h1>Fast, safe courier delivery 🚚</h1><p>Send packages anywhere, pay easily and follow every step until they arrive.</p>
<form method="get" action="track.php" class="search"><input name="no" placeholder="Enter your tracking number" required><button class="btn">🔎 Track</button></form>
<p><?php if (user()): ?><a class="btn light" href="dashboard.php">Go to Dashboard</a><?php else: ?><a class="btn light" href="register.php">Create account</a> <a class="btn ghostlt" href="login.php">Login</a><?php endif; ?></p></div>
<div class="cards">
<div class="card stat"><span class="ico">📦</span><div><b>Send packages</b><small>Register and request a pickup in minutes.</small></div></div>
<div class="card stat"><span class="ico">🔎</span><div><b>Live tracking</b><small>See every delivery step with your tracking number.</small></div></div>
<div class="card stat"><span class="ico">💳</span><div><b>Easy payments</b><small>Cash, mobile money or card.</small></div></div>
<div class="card stat"><span class="ico">🛡️</span><div><b>Secure</b><small>Your account and data are protected.</small></div></div></div>
<?php page_end();
