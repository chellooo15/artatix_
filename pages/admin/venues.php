<?php
require_once __DIR__ . '/../../config/bootstrap.php';
check_admin();

$search = trim($_GET['search'] ?? '');

$sql = "SELECT v.*,
               COUNT(e.id) AS total_events
        FROM venues v
        LEFT JOIN events e ON e.venue_id = v.id
        WHERE 1 = 1";
$params = [];

if ($search !== '') {
    $sql .= " AND (v.name LIKE ? OR v.address LIKE ? OR v.city LIKE ?)";
    $keyword = '%' . $search . '%';
    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;
}

$sql .= " GROUP BY v.id, v.name, v.address, v.city, v.capacity, v.image, v.created_at
          ORDER BY v.name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$venues = $stmt->fetchAll(PDO::FETCH_ASSOC);

$title = 'Kelola Venue';
ob_start();
?>
<div class="container admin-venues-page">
    <div class="admin-venues-heading">
        <h1>Kelola Venue</h1>
        <a href="/pages/admin/venue-create.php" class="btn btn-primary">Tambah Venue</a>
    </div>

    <form class="card admin-venues-filter" method="GET" action="/pages/admin/venues.php">
        <div class="admin-venues-filter-field">
            <label class="form-label" for="venue-search">Cari Venue</label>
            <input class="form-input" id="venue-search" type="search" name="search"
                   placeholder="Nama venue, kota..." value="<?= h($search) ?>">
        </div>
        <div class="admin-venues-filter-actions">
            <button type="submit" class="btn btn-primary">Cari</button>
            <a href="/pages/admin/venues.php" class="btn btn-outline">Reset</a>
        </div>
    </form>

    <div class="card admin-venues-table-card">
        <div class="admin-venues-table-wrap">
            <table class="admin-venues-table">
                <thead>
                    <tr>
                        <th>Gambar</th>
                        <th>Nama Venue</th>
                        <th>Alamat</th>
                        <th>Kota</th>
                        <th>Kapasitas</th>
                        <th>Acara</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$venues): ?>
                    <tr>
                        <td colspan="7" class="admin-venues-empty">
                            <?= $search !== '' ? 'Venue tidak ditemukan.' : 'Belum ada venue.' ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($venues as $venue): ?>
                        <?php
                        $venueImage = !empty($venue['image']) ? asset('uploads/' . basename($venue['image'])) : '';
                        ?>
                        <tr>
                            <td>
                                <?php if ($venueImage): ?>
                                    <img class="admin-venue-image" src="<?= h($venueImage) ?>" alt="<?= h($venue['name']) ?>">
                                <?php else: ?>
                                    <span class="admin-venue-no-image">No Image</span>
                                <?php endif; ?>
                            </td>
                            <td class="admin-venue-name">
                                <strong><?= h($venue['name']) ?></strong>
                            </td>
                            <td class="admin-venue-address"><?= h($venue['address'] ?: '-') ?></td>
                            <td><?= h($venue['city'] ?: '-') ?></td>
                            <td><?= $venue['capacity'] !== null ? number_format((int)$venue['capacity'], 0, ',', '.') : '-' ?></td>
                            <td><?= (int)$venue['total_events'] ?> acara</td>
                            <td class="admin-venue-actions">
                                <a href="/pages/admin/venue-edit.php?id=<?= (int)$venue['id'] ?>" class="btn btn-outline btn-sm">Edit</a>
                                <form action="/actions/venue_manage_action.php" method="POST"
                                      onsubmit="return confirm('Yakin ingin menghapus venue ini? Venue yang masih digunakan acara tidak dapat dihapus.');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete_venue">
                                    <input type="hidden" name="venue_id" value="<?= (int)$venue['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm" <?= (int)$venue['total_events'] > 0 ? 'disabled title="Venue masih digunakan oleh acara"' : '' ?>>Hapus</button>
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
.admin-venues-page{padding-top:2.1rem;padding-bottom:2rem;min-height:calc(100vh - 360px)}
.admin-venues-heading{display:flex;align-items:center;justify-content:space-between;gap:1rem;margin-bottom:1.35rem}
.admin-venues-heading h1{margin:0;font-size:2rem}
.admin-venues-filter{display:flex;align-items:flex-end;gap:.9rem;padding:1.35rem 1.4rem;margin-bottom:1.2rem}
.admin-venues-filter-field{width:min(100%,318px)}
.admin-venues-filter-field .form-label{display:block;margin-bottom:.45rem}
.admin-venues-filter-actions{display:flex;gap:.5rem}
.admin-venues-table-card{overflow:hidden}
.admin-venues-table-wrap{width:100%;overflow-x:auto}
.admin-venues-table{width:100%;border-collapse:collapse;min-width:900px}
.admin-venues-table th{font-size:.72rem;letter-spacing:.035em;text-transform:uppercase;color:var(--text-muted);font-weight:600;text-align:left;padding:1rem .85rem;background:var(--bg-subtle);border-bottom:1px solid var(--border)}
.admin-venues-table td{padding:1rem .85rem;border-bottom:1px solid var(--border);vertical-align:middle;font-size:.9rem}
.admin-venues-table tbody tr:last-child td{border-bottom:0}
.admin-venue-image,.admin-venue-no-image{display:flex;width:54px;height:38px;object-fit:cover;align-items:center;justify-content:center;border-radius:4px}
.admin-venue-no-image{background:var(--bg-subtle);font-size:.65rem;color:var(--text-muted)}
.admin-venue-name strong{font-weight:600}
.admin-venue-address{max-width:220px}
.admin-venue-actions{white-space:nowrap}
.admin-venue-actions form{display:inline-block;margin:0}
.admin-venue-actions .btn{margin:0 .1rem}
.admin-venue-actions button:disabled{opacity:.45;cursor:not-allowed}
.admin-venues-empty{text-align:center!important;padding:2.5rem!important;color:var(--text-muted)}
@media(max-width:700px){.admin-venues-heading{align-items:flex-start}.admin-venues-heading h1{font-size:1.6rem}.admin-venues-filter{align-items:stretch;flex-direction:column}.admin-venues-filter-field{width:100%}.admin-venues-filter-actions{padding-top:.2rem}}
</style>
<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>
