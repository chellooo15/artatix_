<?php
require_once __DIR__ . '/../../config/bootstrap.php';
check_login();
$orderId = (int)($_GET['id'] ?? 0);
$order = get_order($pdo, $orderId, $_SESSION['user']['id']);
if (!$order) { http_response_code(404); redirect('/pages/user/orders.php'); }
$order_items = get_order_items($pdo, $order['id']);
$title = 'Detail Pesanan';
ob_start();
?>
<?php
$orderNo = '#' . str_pad((string)$order['id'],8,'0',STR_PAD_LEFT);
$status = strtolower((string)$order['status']);
$paid = in_array($status,['paid','success','completed','lunas'],true);
?>
<div class="container order-detail-page">
    <div class="breadcrumb"><a href="/">Beranda</a> / <a href="/pages/user/orders.php">Pesanan Saya</a> / <?= h($orderNo) ?></div>
    <div class="order-detail-layout">
        <section class="order-detail-main">
            <article class="card order-event-card">
                <div class="card-header"><h3><?= h($order['event_name']) ?></h3><span class="badge <?= ($order['event_status'] ?? '') === 'po_open' ? 'badge-warning' : 'badge-success' ?>"><?= h(eventStatusLabel($order['event_status'] ?? 'public')) ?></span></div>
                <div class="card-body"><p class="event-meta">▦ <?= h(!empty($order['event_date']) ? date('d F Y',strtotime($order['event_date'])) : '-') ?> &nbsp; ◷ <?= h($order['event_time'] ?? '-') ?></p><p class="event-meta">⌖ <?= h($order['venue_name'] ?? '-') ?><?= !empty($order['venue_city']) ? ', '.h($order['venue_city']) : '' ?></p></div>
            </article>
            <article class="card detail-info-card">
                <div class="card-header"><h3>Detail Pesanan</h3></div>
                <div class="card-body order-kv">
                    <div><span>Nomor Pesanan</span><strong class="font-mono"><?= h($orderNo) ?></strong></div>
                    <div><span>Tanggal Pesan</span><strong><?= h(!empty($order['created_at']) ? date('d F Y H:i',strtotime($order['created_at'])) : '-') ?></strong></div>
                    <div><span>Status</span><span class="badge <?= $paid ? 'badge-success' : 'badge-warning' ?>"><?= h($paid ? 'Lunas' : ucfirst($status)) ?></span></div>
                    <div><strong>Total</strong><strong><?= h(format_rupiah($order['total_amount'])) ?></strong></div>
                </div>
            </article>
            <article class="card detail-info-card">
                <div class="card-header"><h3>Tiket</h3></div>
                <div class="card-body ticket-code-grid">
                    <?php
                    $ticketCount = 0;
                    foreach ($order_items as $item):
                        for ($n=0; $n<(int)$item['quantity']; $n++):
                            $ticketCount++;
                            $ticketCode = 'ATX-' . strtoupper(substr(hash('sha256', $order['id'] . '-' . $item['id'] . '-' . $n), 0, 12));
                            $ticketUrl = '/pages/user/ticket-detail.php?id=' . (int)$order['id'] . '&ticket=' . $ticketCount;
                    ?>
                        <div class="ticket-code-card">
                            <strong><?= h($ticketCode) ?></strong>
                            <span><?= h($item['ticket_name'] ?? 'Tiket') ?></span>
                            <?php if ($paid): ?>
                                <a class="btn btn-primary btn-sm" href="<?= h($ticketUrl) ?>">Lihat Tiket</a>
                            <?php else: ?>
                                <span class="ticket-code-note">Tiket tersedia setelah pembayaran dikonfirmasi.</span>
                            <?php endif; ?>
                        </div>
                    <?php endfor; endforeach; ?>
                    <?php if ($ticketCount === 0): ?><p class="text-muted">Detail tiket belum tersedia.</p><?php endif; ?>
                </div>
            </article>
            <article class="card detail-info-card">
                <div class="card-header"><h3>Item Pesanan</h3></div>
                <div class="table-responsive"><table class="table"><thead><tr><th>Kategori</th><th>Harga</th><th>Jumlah</th><th>Subtotal</th></tr></thead><tbody>
                <?php foreach ($order_items as $item): ?><tr><td><?= h($item['ticket_name'] ?? 'Tiket') ?></td><td><?= h(format_rupiah($item['unit_price'])) ?></td><td><?= (int)$item['quantity'] ?></td><td><?= h(format_rupiah((float)$item['subtotal'])) ?></td></tr><?php endforeach; ?>
                </tbody></table></div>
            </article>
        </section>
        <aside class="card payment-summary-card">
            <div class="card-header"><h3>Ringkasan Pembayaran</h3></div>
            <div class="card-body">
                <div><span>Subtotal</span><strong><?= h(format_rupiah($order['total_amount'])) ?></strong></div>
                <div><span>Biaya Admin</span><strong><?= h(format_rupiah(0)) ?></strong></div>
                <hr><div class="summary-total"><strong>Total</strong><strong><?= h(format_rupiah($order['total_amount'])) ?></strong></div>
                <div class="payment-confirmation <?= $paid ? 'paid' : '' ?>"><strong><?= $paid ? '✓ Pembayaran Dikonfirmasi' : '⌛ Menunggu Pembayaran' ?></strong><p><?= $paid ? 'Tiket Anda sudah tersedia.' : 'Selesaikan pembayaran sesuai instruksi yang diberikan.' ?></p></div>
            </div>
        </aside>
    </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>
