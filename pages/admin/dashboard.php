<?php
require_once __DIR__ . '/../../config/bootstrap.php';
check_admin();
$admin_stats = get_admin_dashboard_stats($pdo);
$admin_orders = get_admin_recent_orders($pdo);
$admin_events = get_admin_events($pdo);
$admin_flash_codes = get_admin_flash_codes($pdo);
$admin_venues = get_admin_venues($pdo);
$title = 'Dashboard Admin';
ob_start();
?>
<?php
$adminName = current_user()['name'] ?? 'Admin';
?>
<div class="container admin-dashboard">
    <div class="admin-dashboard-heading">
        <div>
            <h1>Dashboard Admin</h1>
            <p class="text-muted">Ringkasan aktivitas Artatix</p>
        </div>
        <p class="admin-welcome">Selamat datang, <?= h($adminName) ?></p>
    </div>

    <section class="admin-stat-grid">
        <article class="card admin-stat-card">
            <div><span>Total Acara</span><strong><?= (int)$admin_stats['total_events'] ?></strong></div>
            <span class="admin-stat-icon admin-icon-purple">▣</span>
        </article>
        <article class="card admin-stat-card">
            <div><span>Acara Aktif</span><strong><?= (int)$admin_stats['active_events'] ?></strong></div>
            <span class="admin-stat-icon admin-icon-green">◷</span>
        </article>
        <article class="card admin-stat-card">
            <div><span>Total Pesanan</span><strong><?= (int)$admin_stats['total_orders'] ?></strong></div>
            <span class="admin-stat-icon admin-icon-blue">⌕</span>
        </article>
        <article class="card admin-stat-card">
            <div><span>Total Pendapatan</span><strong class="admin-revenue"><?= h(format_rupiah($admin_stats['total_revenue'])) ?></strong></div>
            <span class="admin-stat-icon admin-icon-yellow">＄</span>
        </article>
    </section>

    <section class="admin-dashboard-grid">
        <article class="card admin-panel">
            <div class="admin-panel-heading">
                <h2>Pesanan Terbaru</h2>
                <a class="btn btn-outline btn-sm" href="/pages/admin/dashboard.php">Lihat Semua</a>
            </div>
            <div class="table-responsive">
                <table class="table admin-table admin-table-orders">
                    <thead><tr><th>ID</th><th>Acara</th><th>Pembeli</th><th>Total</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php if (count($admin_orders) > 0): ?>
                        <?php foreach ($admin_orders as $order): ?>
                            <?php
                            $orderStatus = strtolower((string)($order['status'] ?? ''));
                            $orderPaid = in_array($orderStatus, ['paid', 'success', 'completed', 'lunas'], true);
                            ?>
                            <tr>
                                <td class="font-mono">#<?= str_pad((string)$order['id'], 6, '0', STR_PAD_LEFT) ?></td>
                                <td><?= h($order['event_name'] ?? 'Acara') ?></td>
                                <td><?= h($order['buyer_name'] ?? '-') ?></td>
                                <td><?= h(format_rupiah($order['total_amount'] ?? 0)) ?></td>
                                <td><span class="badge <?= $orderPaid ? 'badge-success' : 'badge-warning' ?>"><?= h($orderPaid ? 'Lunas' : ucfirst($orderStatus ?: 'Pending')) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="admin-empty">Belum ada pesanan.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </article>

        <article class="card admin-panel">
            <div class="admin-panel-heading">
                <h2>List Acara</h2>
                <a class="btn btn-outline btn-sm" href="/pages/admin/events.php">Lihat Semua</a>
            </div>
            <div class="table-responsive">
                <table class="table admin-table admin-table-events">
                    <thead><tr><th>Acara</th><th>Tanggal</th><th>Status</th><th>Kuota Flash Sale</th></tr></thead>
                    <tbody>
                    <?php if (count($admin_events) > 0): ?>
                        <?php foreach ($admin_events as $event): ?>
                            <tr>
                                <td><?= h($event['name']) ?></td>
                                <td><?= h(!empty($event['event_date']) ? date('d F Y', strtotime($event['event_date'])) : '-') ?></td>
                                <td>
                                    <?php
                                    $eventBadge = 'badge-secondary';
                                    if ($event['status'] === 'po_open') $eventBadge = 'badge-warning';
                                    if ($event['status'] === 'public') $eventBadge = 'badge-success';
                                    if ($event['status'] === 'cancelled') $eventBadge = 'badge-danger';
                                    ?>
                                    <span class="badge <?= $eventBadge ?>"><?= h(eventStatusLabel($event['status'])) ?></span>
                                </td>
                                <td><?= (int)($event['po_quota'] ?? 0) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="4" class="admin-empty">Belum ada acara.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </article>

        <article class="card admin-panel">
            <div class="admin-panel-heading">
                <h2>Kode Flash Sale Terbaru</h2>
                <a class="btn btn-outline btn-sm" href="/pages/admin/po-codes.php">Lihat Semua</a>
            </div>
            <div class="table-responsive">
                <table class="table admin-table">
                    <thead><tr><th>Kode Flash Sale</th><th>Acara</th><th>Sisa</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php if (count($admin_flash_codes) > 0): ?>
                        <?php foreach ($admin_flash_codes as $flashCode): ?>
                            <?php
                            $remaining = $flashCode['remaining'] ?? $flashCode['quota'] ?? $flashCode['quantity'] ?? $flashCode['max_uses'] ?? 0;
                            $flashStatus = $flashCode['status'] ?? 'Aktif';
                            ?>
                            <tr>
                                <td class="font-mono"><?= h($flashCode['flash_code']) ?></td>
                                <td><?= h($flashCode['event_name'] ?? '-') ?></td>
                                <td><?= (int)$remaining ?></td>
                                <td><span class="badge badge-success"><?= h(ucfirst((string)$flashStatus)) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="4" class="admin-empty">Belum ada kode Flash Sale.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </article>

        <article class="card admin-panel">
            <div class="admin-panel-heading">
                <h2>Venue</h2>
                <a class="btn btn-outline btn-sm" href="/pages/admin/venues.php">Lihat Semua</a>
            </div>
            <div class="table-responsive">
                <table class="table admin-table">
                    <thead><tr><th>Nama Venue</th><th>Kapasitas</th><th>Acara</th></tr></thead>
                    <tbody>
                    <?php if (count($admin_venues) > 0): ?>
                        <?php foreach ($admin_venues as $venue): ?>
                            <tr>
                                <td><strong><?= h($venue['name']) ?></strong><small><?= h($venue['city'] ?? '') ?></small></td>
                                <td><?= (int)$venue['capacity'] ?></td>
                                <td><?= (int)$venue['total_events'] ?> acara</td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="3" class="admin-empty">Belum ada venue.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </article>

        <article class="card admin-panel admin-action-panel">
            <div class="admin-panel-heading"><h2>Pesanan Perlu Tindakan</h2></div>
            <div class="admin-action-links">
                <a href="/pages/admin/dashboard.php" class="admin-pending-link">◷ Menunggu Pembayaran (<?= (int)$admin_stats['pending_orders'] ?>)</a>
                <a href="/pages/admin/dashboard.php" class="btn btn-primary btn-sm">✓ Verifikasi Pembayaran (<?= (int)$admin_stats['verification_orders'] ?>)</a>
            </div>
        </article>

        <article class="card admin-panel admin-action-panel">
            <div class="admin-panel-heading"><h2>Menu Cepat</h2></div>
            <div class="admin-quick-links">
                <a class="btn btn-outline" href="/pages/admin/event-create.php">＋ Tambah Acara</a>
                <a class="btn btn-outline" href="/pages/admin/ticket-class-create.php">▤ Tambah Kelas Tiket</a>
                <a class="btn btn-outline" href="/pages/admin/venue-create.php">⌖ Tambah Venue</a>
                <a class="btn btn-outline" href="/pages/admin/flash-sale-create.php">▤ Buat Kode Flash Sale</a>
            </div>
        </article>
    </section>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>
