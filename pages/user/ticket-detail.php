<?php
require_once __DIR__ . '/../../config/bootstrap.php';
check_login();
$orderId = (int)($_GET['id'] ?? 0);
$ticketIndex = (int)($_GET['ticket'] ?? 1);
$order = get_order($pdo, $orderId, $_SESSION['user']['id']);
if (!$order) { redirect('/pages/user/orders.php'); }
$order_items = get_order_items($pdo, $order['id']);
$ticketOffset = 0;
$selectedTicket = null;
foreach ($order_items as $ticketItem) {
    $quantity = (int)$ticketItem['quantity'];
    if ($ticketIndex > $ticketOffset && $ticketIndex <= $ticketOffset + $quantity) {
        $selectedTicket = [
            'item' => $ticketItem,
            'code' => 'ATX-' . strtoupper(substr(hash('sha256', $order['id'] . '-' . $ticketItem['id'] . '-' . ($ticketIndex - $ticketOffset - 1)), 0, 12)),
            'index' => $ticketIndex
        ];
        break;
    }
    $ticketOffset += $quantity;
}
if (!$selectedTicket) { redirect('/pages/user/orders.php'); }
$title = 'Detail Tiket';
ob_start();
?>
<?php
$orderNo = '#' . str_pad((string)$order['id'], 8, '0', STR_PAD_LEFT);
$item = $selectedTicket['item'];
$eventDate = !empty($order['event_date']) ? date('d F Y', strtotime($order['event_date'])) : '-';
$eventTime = !empty($order['event_time']) ? date('H:i', strtotime($order['event_time'])) : '-';
?>
<div class="container purchased-ticket-page">
    <div class="breadcrumb"><a href="/">Beranda</a> / <a href="/pages/user/orders.php">Pesanan Saya</a> / <a href="/pages/user/order-detail.php?id=<?= (int)$order['id'] ?>">Pesanan <?= h($orderNo) ?></a> / Tiket <?= (int)$selectedTicket['index'] ?></div>
    <div class="purchased-ticket-heading">
        <div><h1>Tiket Anda</h1><p class="text-muted">Tunjukkan tiket ini saat memasuki area acara.</p></div>
        <button type="button" class="btn btn-outline ticket-print-button" onclick="window.print()">Cetak Tiket</button>
    </div>
    <section class="purchased-ticket">
        <div class="purchased-ticket-top"><div class="purchased-ticket-brand"><span class="ticket-brand-mark">A</span><strong>Artatix</strong></div><span class="badge badge-success">Pembayaran Lunas</span></div>
        <div class="purchased-ticket-event"><span class="purchased-ticket-eyebrow">E-TICKET · TIKET #<?= (int)$selectedTicket['index'] ?></span><h2><?= h($order['event_name'] ?? 'Acara') ?></h2><p><?= h($order['venue_name'] ?? '-') ?><?= !empty($order['venue_city']) ? ', ' . h($order['venue_city']) : '' ?></p></div>
        <div class="purchased-ticket-meta">
            <div><span>Tanggal</span><strong><?= h($eventDate) ?></strong></div>
            <div><span>Waktu</span><strong><?= h($eventTime) ?> WIB</strong></div>
            <div><span>Kategori</span><strong><?= h($item['ticket_name'] ?? 'Tiket') ?></strong></div>
            <div><span>Pemilik Tiket</span><strong><?= h($ticketOwnerName) ?></strong></div>
        </div>
        <div class="purchased-ticket-code"><span>KODE TIKET</span><strong><?= h($selectedTicket['code']) ?></strong><small>Nomor pesanan <?= h($orderNo) ?></small></div>
        <div class="purchased-ticket-footer"><div><span>Status tiket</span><strong>Tiket diterbitkan · Pembayaran lunas</strong></div><div><span>Total pembayaran</span><strong><?= h(format_rupiah($order['total_amount'])) ?></strong></div></div>
    </section>
    <div class="purchased-ticket-actions"><a href="/pages/user/order-detail.php?id=<?= (int)$order['id'] ?>" class="btn btn-outline">Kembali ke Detail Pesanan</a><a href="/pages/user/orders.php" class="btn btn-primary">Riwayat Tiket Saya</a></div>
    <p class="purchased-ticket-note">Simpan tiket ini dan jangan membagikan kode tiket kepada orang lain. Satu kode berlaku untuk satu kali masuk.</p>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>
