<?php
require_once __DIR__ . '/../../config/bootstrap.php';
check_admin();

$selected_event_id = (int)($_GET['event_id'] ?? 0);
$admin_po_events = $pdo->query("SELECT id, name FROM events ORDER BY event_date DESC, id DESC")->fetchAll(PDO::FETCH_ASSOC);
$admin_po_codes = get_admin_po_codes($pdo, $selected_event_id);
$title = 'Kelola Kode Flash Sale';

ob_start();
?>
<div class="container admin-po-codes">
    <div class="admin-po-codes-heading">
        <h1>Kelola Kode Flash Sale</h1>
        <a href="/pages/admin/flash-sale-create.php" class="btn btn-primary">Buat Kode Flash Sale</a>
    </div>

    <section class="card admin-po-filter">
        <form action="/pages/admin/po-codes.php" method="GET">
            <div class="form-group">
                <label class="form-label" for="event_id">Acara</label>
                <select name="event_id" id="event_id" class="form-select">
                    <option value="0">Semua Acara</option>
                    <?php foreach ($admin_po_events as $event): ?>
                        <option value="<?= (int)$event['id'] ?>" <?= $selected_event_id === (int)$event['id'] ? 'selected' : '' ?>>
                            <?= h($event['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="/pages/admin/po-codes.php" class="btn btn-outline">Reset</a>
        </form>
    </section>

    <section class="card admin-po-table-card">
        <div class="table-responsive">
            <table class="table admin-po-table">
                <thead>
                    <tr>
                        <th>Kode Flash Sale</th><th>Acara</th><th>Kuota Maks</th>
                        <th>Terpakai</th><th>Sisa</th><th>Kadaluwarsa</th>
                        <th>Dibuat Oleh</th><th>Status</th><th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($admin_po_codes): ?>
                    <?php foreach ($admin_po_codes as $poCode): ?>
                        <?php
                        $quota = (int)$poCode['quota'];
                        $used = (int)$poCode['used_count'];
                        $remaining = max(0, $quota - $used);
                        $active = (int)$poCode['is_active'] === 1;
                        $expired = !empty($poCode['expires_at']) && strtotime($poCode['expires_at']) < time();
                        if (!$active) { $status = 'Nonaktif'; $statusClass = 'badge-secondary'; }
                        elseif ($expired) { $status = 'Kedaluwarsa'; $statusClass = 'badge-danger'; }
                        elseif ($remaining <= 0) { $status = 'Habis'; $statusClass = 'badge-warning'; }
                        else { $status = 'Aktif'; $statusClass = 'badge-success'; }
                        ?>
                        <tr>
                            <td class="font-mono"><?= h($poCode['code']) ?></td>
                            <td><?= h($poCode['event_name']) ?></td>
                            <td><?= $quota ?></td>
                            <td><?= $used ?></td>
                            <td><?= $remaining ?></td>
                            <td><?= !empty($poCode['expires_at']) ? date('d M Y H:i', strtotime($poCode['expires_at'])) : '<span class="text-muted">Tidak terbatas</span>' ?></td>
                            <td><?= h($poCode['creator_name']) ?></td>
                            <td><span class="badge <?= $statusClass ?>"><?= h($status) ?></span></td>
                            <td>
                                <form action="/actions/admin-delete-po-code.php" method="POST" onsubmit="return confirm('Yakin ingin menghapus kode Flash Sale ini?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int)$poCode['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="9" class="admin-empty">Belum ada kode Flash Sale.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
