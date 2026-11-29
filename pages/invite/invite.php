<?php
require_once __DIR__ . '/../../config/bootstrap.php';
$title = 'Undangan';
ob_start();
?>
<div class="container" style="max-width:640px">
    <div class="card"><div class="card-header"><h2>Undangan Artatix</h2></div><div class="card-body">
        <p>Token undangan: <strong><?= h($_GET['token'] ?? '-') ?></strong></p>
        <p class="text-muted">Undangan akan ditampilkan setelah token diperiksa.</p>
        <a class="btn btn-primary" href="/pages/auth/login.php">Login</a>
    </div></div>
</div>
<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>
