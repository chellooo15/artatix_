<?php
require_once __DIR__ . '/../../config/bootstrap.php';
check_login();
$orders = get_user_orders($pdo, $_SESSION['user']['id']);
$title = 'Pesanan Saya';
ob_start();
?>
<div class="container orders-page">
    <h1>Pesanan Saya</h1>

    <?php if (empty($orders)): ?>
        <div class="card card-body empty-orders">
            <h3>Belum ada pesanan</h3>
            <p class="text-muted">Pesanan tiket yang kamu buat akan muncul di sini.</p>
            <a href="/pages/events/list.php" class="btn btn-primary">Cari Acara</a>
        </div>
    <?php else: ?>
        <div class="card orders-table-card">
            <div class="table-responsive orders-table-responsive">
                <table class="table orders-table" aria-label="Daftar pesanan saya">
                    <thead>
                        <tr>
                            <th scope="col">Nomor Pesanan</th>
                            <th scope="col">Acara</th>
                            <th scope="col">Tanggal</th>
                            <th scope="col">Jumlah</th>
                            <th scope="col">Total</th>
                            <th scope="col">Status</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <?php
                                $status = strtolower(trim((string)($order['status'] ?? '')));
                                $paid = in_array($status, ['paid', 'success', 'completed', 'lunas'], true);
                                $orderUrl = '/pages/user/order-detail.php?id=' . (int)$order['id'];
                                $eventDate = !empty($order['event_date'])
                                    ? date('d F Y', strtotime($order['event_date']))
                                    : '-';
                            ?>
                            <tr>
                                <td class="order-number">#<?= str_pad((string)$order['id'], 8, '0', STR_PAD_LEFT) ?></td>
                                <td class="order-event">
                                    <strong><?= h($order['event_name'] ?? ('Acara #' . $order['event_id'])) ?></strong>
                                    <?php if (!empty($order['venue_name'])): ?>
                                        <small><?= h($order['venue_name']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td class="order-date"><?= h($eventDate) ?></td>
                                <td><?= (int)($order['item_quantity'] ?? 0) ?> tiket</td>
                                <td class="order-total"><?= h(format_rupiah($order['total_amount'])) ?></td>
                                <td>
                                    <span class="badge <?= $paid ? 'badge-success' : 'badge-warning' ?>">
                                        <?= h($paid ? 'Lunas' : ($status !== '' ? ucfirst($status) : 'Menunggu')) ?>
                                    </span>
                                </td>
                                <td>
                                    <a class="btn btn-outline btn-sm order-detail-link" href="<?= h($orderUrl) ?>">Detail</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>
