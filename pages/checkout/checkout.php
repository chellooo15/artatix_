<?php
require_once __DIR__ . '/../../config/bootstrap.php';
check_login();
$title = 'Checkout';
ob_start();
?>
<div class="container" style="max-width:640px">
    <div class="card"><div class="card-header"><h2>Checkout</h2></div><div class="card-body">
        <p>Silakan pilih acara dan kelas tiket terlebih dahulu.</p>
        <a class="btn btn-primary" href="/pages/events/list.php">Lihat Acara</a>
    </div></div>
</div>
<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>
