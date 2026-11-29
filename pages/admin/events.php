<?php
require_once __DIR__ . '/../../config/bootstrap.php';
check_admin();

$search = trim($_GET['search'] ?? '');
$status = trim($_GET['status'] ?? '');
$allowedStatuses = ['draft', 'po_open', 'public', 'cancelled'];

$sql = "SELECT e.*, v.name AS venue_name,
               (SELECT COUNT(*) FROM ticket_classes tc WHERE tc.event_id = e.id) AS ticket_class_count
        FROM events e
        LEFT JOIN venues v ON v.id = e.venue_id
        WHERE 1 = 1";
$params = [];

if ($search !== '') {
    $sql .= " AND e.name LIKE ?";
    $params[] = '%' . $search . '%';
}
if (in_array($status, $allowedStatuses, true)) {
    $sql .= " AND e.status = ?";
    $params[] = $status;
}
$sql .= " ORDER BY e.event_date DESC, e.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);

$hasOrganizerTable = false;
$hasInviteTable = false;
try {
    $hasOrganizerTable = (bool)$pdo->query("SHOW TABLES LIKE 'event_organizers'")->fetchColumn();
    $hasInviteTable = (bool)$pdo->query("SHOW TABLES LIKE 'event_invites'")->fetchColumn();
} catch (PDOException $e) {
    // Optional summary tables; the event list remains usable without them.
}

function admin_event_related_count($pdo, $tableExists, $table, $eventId) {
    if (!$tableExists) return null;
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM `$table` WHERE event_id = ?");
        $stmt->execute([(int)$eventId]);
        return (int)$stmt->fetchColumn();
    } catch (PDOException $e) {
        return null;
    }
}

$title = 'Kelola Acara';
ob_start();
?>
<div class="container admin-events-page">
    <div class="admin-events-heading">
        <h1>Kelola Acara</h1>
        <a href="/pages/admin/event-create.php" class="btn btn-primary">Tambah Acara</a>
    </div>

    <form class="card admin-events-filter" method="GET" action="/pages/admin/events.php">
        <div class="admin-events-filter-field">
            <label class="form-label" for="event-search">Cari Acara</label>
            <input class="form-input" id="event-search" type="search" name="search"
                   placeholder="Nama acara..." value="<?= h($search) ?>">
        </div>
        <div class="admin-events-filter-field">
            <label class="form-label" for="event-status-filter">Status</label>
            <select class="form-select" id="event-status-filter" name="status">
                <option value="">Semua</option>
                <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>>Draft</option>
                <option value="po_open" <?= $status === 'po_open' ? 'selected' : '' ?>>Flash Sale</option>
                <option value="public" <?= $status === 'public' ? 'selected' : '' ?>>For Sale</option>
                <option value="cancelled" <?= $status === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
            </select>
        </div>
        <div class="admin-events-filter-actions">
            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="/pages/admin/events.php" class="btn btn-outline">Reset</a>
        </div>
    </form>

    <div class="card admin-events-table-card">
        <div class="admin-events-table-wrap">
            <table class="admin-events-table">
                <thead>
                    <tr>
                        <th>Banner</th>
                        <th>Nama Acara</th>
                        <th>Tanggal &amp; Waktu</th>
                        <th>Venue</th>
                        <th>Status</th>
                        <th>Kuota<br>Flash Sale</th>
                        <th>Kelas<br>Tiket</th>
                        <th>Organizer</th>
                        <th>Invite</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$events): ?>
                    <tr><td colspan="10" class="admin-events-empty">Tidak ada acara yang cocok dengan filter.</td></tr>
                <?php else: ?>
                    <?php foreach ($events as $event): ?>
                        <?php
                        $organizerCount = admin_event_related_count($pdo, $hasOrganizerTable, 'event_organizers', $event['id']);
                        $inviteCount = admin_event_related_count($pdo, $hasInviteTable, 'event_invites', $event['id']);
                        $banner = !empty($event['banner_image']) ? eventBannerUrl($event['banner_image']) : '';
                        $statusClass = [
                            'draft' => 'draft',
                            'po_open' => 'po-open',
                            'public' => 'public',
                            'cancelled' => 'cancelled'
                        ][$event['status']] ?? 'draft';
                        ?>
                        <tr>
                            <td>
                                <?php if ($banner): ?>
                                    <img class="admin-event-banner-thumb" src="<?= h($banner) ?>" alt="Banner <?= h($event['name']) ?>">
                                <?php else: ?>
                                    <span class="admin-event-no-image">No Image</span>
                                <?php endif; ?>
                            </td>
                            <td class="admin-event-name">
                                <strong><?= h($event['name']) ?></strong>
                                <small>#<?= (int)$event['id'] ?></small>
                            </td>
                            <td class="admin-event-date">
                                <span><?= h(date('d F Y', strtotime($event['event_date']))) ?></span>
                                <small><?= h(substr((string)$event['event_time'], 0, 5)) ?></small>
                            </td>
                            <td><?= h($event['venue_name'] ?? '-') ?></td>
                            <td><span class="admin-event-status <?= h($statusClass) ?>"><?= h(eventStatusLabel($event['status'])) ?></span></td>
                            <td><?= (int)($event['po_quota'] ?? 0) > 0 ? number_format((int)$event['po_quota']) : '-' ?></td>
                            <td><?= (int)$event['ticket_class_count'] ?> kelas</td>
                            <td>
                                <?= $organizerCount === null || $organizerCount === 0 ? '-' : '<span class="admin-event-organizer-count">' . $organizerCount . ' org</span>' ?>
                            </td>
                            <td><?= $inviteCount === null || $inviteCount === 0 ? '-' : $inviteCount ?></td>
                            <td class="admin-event-actions">
                                <a href="/pages/admin/event-edit.php?id=<?= (int)$event['id'] ?>" class="btn btn-outline btn-sm">Edit</a>
                                <form action="/actions/event_manage_action.php" method="POST"
                                      onsubmit="return confirm('Yakin ingin menghapus acara ini? Acara yang sudah memiliki pesanan atau kelas tiket tidak dapat dihapus.');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete_event">
                                    <input type="hidden" name="event_id" value="<?= (int)$event['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
.admin-events-page{padding-top:2.1rem;padding-bottom:2rem}
.admin-events-heading{display:flex;align-items:center;justify-content:space-between;gap:1rem;margin-bottom:1.35rem}
.admin-events-heading h1{margin:0;font-size:2rem}
.admin-events-filter{display:flex;align-items:flex-end;gap:.9rem;padding:1.35rem 1.4rem;margin-bottom:1.2rem}
.admin-events-filter-field{width:min(100%,235px)}
.admin-events-filter-field .form-label{display:block;margin-bottom:.45rem}
.admin-events-filter-actions{display:flex;gap:.5rem}
.admin-events-table-card{overflow:hidden}
.admin-events-table-wrap{width:100%;overflow-x:auto}
.admin-events-table{width:100%;border-collapse:collapse;min-width:990px}
.admin-events-table th{font-size:.72rem;letter-spacing:.035em;text-transform:uppercase;color:var(--text-muted);font-weight:600;text-align:left;padding:1rem .85rem;background:var(--bg-subtle);border-bottom:1px solid var(--border)}
.admin-events-table td{padding:1rem .85rem;border-bottom:1px solid var(--border);vertical-align:middle;font-size:.9rem}
.admin-events-table tbody tr:last-child td{border-bottom:0}
.admin-event-banner-thumb{display:block;width:54px;height:38px;object-fit:cover;border-radius:4px}
.admin-event-no-image{display:flex;width:54px;height:38px;align-items:center;justify-content:center;background:var(--bg-subtle);border-radius:4px;font-size:.65rem;color:var(--text-muted)}
.admin-event-name strong,.admin-event-name small,.admin-event-date span,.admin-event-date small{display:block}
.admin-event-name strong{font-weight:600;max-width:155px}
.admin-event-name small,.admin-event-date small{color:var(--text-muted);margin-top:.2rem}
.admin-event-date{min-width:118px;line-height:1.45}
.admin-event-status{display:inline-flex;align-items:center;justify-content:center;min-width:58px;padding:.28rem .62rem;border-radius:999px;font-size:.72rem;font-weight:600;white-space:nowrap}
.admin-event-status.draft{background:rgba(99,102,241,.17);color:#a5b4fc}
.admin-event-status.po-open{background:rgba(245,158,11,.16);color:#fbbf24}
.admin-event-status.public{background:rgba(16,185,129,.16);color:#34d399}
.admin-event-status.cancelled{background:rgba(239,68,68,.15);color:#f87171}
.admin-event-organizer-count{display:inline-block;padding:.3rem .6rem;border-radius:999px;background:rgba(99,102,241,.2);color:#a5b4fc;font-size:.72rem}
.admin-event-actions{white-space:nowrap}
.admin-event-actions form{display:inline-block;margin:0}
.admin-event-actions .btn{margin:0 .1rem}
.admin-events-empty{text-align:center!important;padding:2.5rem!important;color:var(--text-muted)}
@media(max-width:700px){.admin-events-heading{align-items:flex-start}.admin-events-heading h1{font-size:1.6rem}.admin-events-filter{align-items:stretch;flex-direction:column}.admin-events-filter-field{width:100%}.admin-events-filter-actions{padding-top:.2rem}}
</style>
<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>
