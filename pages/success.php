<?php
require_once __DIR__ . '/../config/bootstrap.php';
check_login();
$orderId = (int)($_SESSION['last_order_id'] ?? 0);
$order = $orderId ? get_order($pdo, $orderId, $_SESSION['user']['id']) : null;
if (!$order) { redirect('/pages/user/orders.php'); }
$order_items = get_order_items($pdo, $order['id']);
$title = 'Pembelian Berhasil';
ob_start();
?>
<?php
$orderNo = '#' . str_pad((string)$order['id'],8,'0',STR_PAD_LEFT);
$expiry = !empty($order['expires_at'])
    ? $order['expires_at']
    : date('Y-m-d H:i:s', strtotime(($order['created_at'] ?? 'now') . ' +2 hours'));
?>
<div class="success-page">
    <section class="card success-card">
        <div class="success-icon">✓</div>
        <h1>Pembelian Berhasil!</h1>
        <p class="text-muted">Pesanan Anda telah dibuat dan menunggu pembayaran.</p>
        <div class="success-detail">
            <strong>Detail Pesanan</strong>
            <div><span>Nomor Pesanan</span><b class="font-mono"><?= h($orderNo) ?></b></div>
            <div><span>Acara</span><b><?= h($order['event_name']) ?></b></div>
            <div><span>Tanggal</span><b><?= h(!empty($order['event_date']) ? date('d F Y',strtotime($order['event_date'])) : '-') ?></b></div>
            <?php foreach ($order_items as $item): ?><div><span><?= h($item['ticket_name'] ?? 'Tiket') ?> (<?= (int)$item['quantity'] ?>x)</span><b><?= h(format_rupiah((float)($item['subtotal'] ?? ((float)($item['unit_price'] ?? 0) * (int)$item['quantity'])))) ?></b></div><?php endforeach; ?>
            <hr><div class="success-total"><strong>Total</strong><strong><?= h(format_rupiah($order['total_amount'])) ?></strong></div>
        </div>
        <div class="payment-countdown">
            <span>Sisa waktu pembayaran</span>
            <strong data-countdown="<?= h($expiry) ?>">--:--:--</strong>
            <small>Kedaluwarsa: <?= h(date('d F Y H:i',strtotime($expiry))) ?></small>
        </div>
        <div class="success-actions">
            <a class="btn btn-outline" href="/pages/user/orders.php">Lihat Pesanan</a>
            <a class="btn btn-primary" href="<?= '/pages/user/order-detail.php?id=' . (int)$order['id'] ?>">Lihat Detail</a>
        </div>
        <p class="form-help">Selesaikan pembayaran sebelum waktu habis agar pesanan tidak kedaluwarsa.</p>
    </section>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/layouts/main.php';
?>
