<?php
require_once __DIR__ . '/../../config/bootstrap.php';
check_admin();
$title = 'Tambah Venue';
ob_start();
?>
<div class="container admin-create-event">
    <div class="admin-breadcrumb">
        <a href="/pages/admin/dashboard.php">Dashboard</a> / <a href="/pages/admin/dashboard.php">Venue</a> / Tambah Baru
    </div>

    <section class="card admin-event-form-card">
        <div class="admin-event-form-heading">
            <h1>Tambah Venue</h1>
        </div>
        <form action="/actions/admin_action.php" method="POST" enctype="multipart/form-data" class="admin-event-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="admin_create_venue">

            <div class="form-group">
                <label class="form-label" for="venue-name">Nama Venue *</label>
                <input class="form-input" id="venue-name" type="text" name="name" value="<?= old('name') ?>" placeholder="Contoh: Gelora Bung Karno, Istora Senayan" maxlength="255" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="venue-address">Alamat Lengkap</label>
                <textarea class="form-textarea" id="venue-address" name="address" placeholder="Alamat lengkap venue"><?= old('address') ?></textarea>
            </div>

            <div class="admin-form-two-columns">
                <div class="form-group">
                    <label class="form-label" for="venue-city">Kota *</label>
                    <input class="form-input" id="venue-city" type="text" name="city" value="<?= old('city') ?>" placeholder="Contoh: Jakarta" maxlength="100" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="venue-capacity">Kapasitas Maksimal</label>
                    <input class="form-input" id="venue-capacity" type="number" name="capacity" value="<?= old('capacity') ?>" min="1" placeholder="Contoh: 50000">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="venue-image">Gambar Venue</label>
                <input class="form-input admin-file-input" id="venue-image" type="file" name="image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                <p class="form-help">Format: JPG, PNG, WebP. Maksimal 5MB.</p>
            </div>

            <div class="admin-event-form-actions">
                <a href="/pages/admin/dashboard.php" class="btn btn-outline">Batal</a>
                <button type="submit" class="btn btn-primary">Simpan Venue</button>
            </div>
        </form>
    </section>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>
