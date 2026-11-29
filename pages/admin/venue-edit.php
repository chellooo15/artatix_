<?php
require_once __DIR__ . '/../../config/bootstrap.php';
check_admin();

$venueId = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM venues WHERE id = ? LIMIT 1");
$stmt->execute([$venueId]);
$venue = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$venue) {
    set_flash('error', 'Venue tidak ditemukan.');
    redirect('/pages/admin/venues.php');
}

$title = 'Edit Venue';
ob_start();
?>
<div class="container admin-create-event">
    <div class="admin-breadcrumb">
        <a href="/pages/admin/dashboard.php">Dashboard</a> /
        <a href="/pages/admin/venues.php">Kelola Venue</a> / Edit Venue
    </div>

    <section class="card admin-event-form-card">
        <div class="admin-event-form-heading">
            <h1>Edit Venue</h1>
        </div>
        <form action="/actions/venue_manage_action.php" method="POST" enctype="multipart/form-data" class="admin-event-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_venue">
            <input type="hidden" name="venue_id" value="<?= (int)$venue['id'] ?>">

            <div class="form-group">
                <label class="form-label" for="venue-name">Nama Venue *</label>
                <input class="form-input" id="venue-name" type="text" name="name" value="<?= h($venue['name']) ?>" maxlength="255" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="venue-address">Alamat Lengkap</label>
                <textarea class="form-textarea" id="venue-address" name="address" placeholder="Alamat lengkap venue"><?= h($venue['address'] ?? '') ?></textarea>
            </div>

            <div class="admin-form-two-columns">
                <div class="form-group">
                    <label class="form-label" for="venue-city">Kota *</label>
                    <input class="form-input" id="venue-city" type="text" name="city" value="<?= h($venue['city']) ?>" maxlength="100" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="venue-capacity">Kapasitas Maksimal</label>
                    <input class="form-input" id="venue-capacity" type="number" name="capacity" value="<?= h($venue['capacity'] ?? '') ?>" min="1" placeholder="Contoh: 50000">
                </div>
            </div>

            <?php if (!empty($venue['image'])): ?>
                <div class="form-group">
                    <label class="form-label">Gambar Saat Ini</label>
                    <img src="<?= h(asset('uploads/' . basename($venue['image']))) ?>" alt="<?= h($venue['name']) ?>" style="display:block;max-width:220px;max-height:130px;object-fit:cover;border-radius:6px">
                </div>
            <?php endif; ?>

            <div class="form-group">
                <label class="form-label" for="venue-image">Ganti Gambar Venue</label>
                <input class="form-input admin-file-input" id="venue-image" type="file" name="image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                <p class="form-help">Kosongkan jika tidak ingin mengganti gambar. Format JPG, PNG, WebP. Maksimal 5MB.</p>
            </div>

            <div class="admin-event-form-actions">
                <a href="/pages/admin/venues.php" class="btn btn-outline">Batal</a>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </section>
</div>
<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>
