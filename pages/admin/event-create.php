<?php
require_once __DIR__ . '/../../config/bootstrap.php';
check_admin();
$venues = get_venues($pdo);
$title = 'Buat Acara Baru';
ob_start();
?>
<?php
$venues = get_venues($pdo);
?>
<div class="container admin-create-event">
    <div class="admin-breadcrumb">
        <a href="/pages/admin/dashboard.php">Dashboard</a> / <a href="/pages/admin/dashboard.php">Acara</a> / Tambah Baru
    </div>

    <section class="card admin-event-form-card">
        <div class="admin-event-form-heading">
            <h1>Buat Acara Baru</h1>
        </div>
        <form action="/actions/admin_action.php" method="POST" enctype="multipart/form-data" class="admin-event-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="admin_create_event">

            <div class="form-group">
                <label class="form-label" for="event-name">Nama Acara *</label>
                <input class="form-input" id="event-name" type="text" name="name" placeholder="Contoh: Konser Superstar 2024" value="<?= old('name') ?>" required maxlength="255">
            </div>

            <div class="form-group">
                <label class="form-label" for="event-description">Deskripsi</label>
                <textarea class="form-textarea" id="event-description" name="description" placeholder="Deskripsi acara, lineup artis, dll."><?= old('description') ?></textarea>
            </div>

            <div class="admin-form-two-columns">
                <div class="form-group">
                    <label class="form-label" for="event-date">Tanggal Acara *</label>
                    <input class="form-input" id="event-date" type="date" name="event_date" value="<?= old('event_date') ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="event-time">Waktu Acara *</label>
                    <input class="form-input" id="event-time" type="time" name="event_time" value="<?= old('event_time') ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="venue-id">Venue</label>
                <select class="form-select" id="venue-id" name="venue_id">
                    <option value="">-- Pilih Venue --</option>
                    <?php foreach ($venues as $venue): ?>
                        <option value="<?= (int)$venue['id'] ?>" <?= (string)($_POST['venue_id'] ?? '') === (string)$venue['id'] ? 'selected' : '' ?>><?= h($venue['name']) ?> - <?= h($venue['city'] ?? '') ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="form-help">Belum ada venue? Tambah venue terlebih dahulu melalui menu admin.</p>
            </div>

            <div class="form-group">
                <label class="form-label" for="banner-image">Banner Acara</label>
                <input class="form-input admin-file-input" id="banner-image" type="file" name="banner_image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                <p class="form-help">Format: JPG, PNG, WebP. Maksimal 5MB. Rasio disarankan 16:9.</p>
            </div>

            <div class="admin-form-divider"></div>
            <h2 class="admin-form-section-title">Pengaturan Flash Sale (Opsional)</h2>

            <div class="form-group">
                <label class="form-label" for="event-status">Status Acara</label>
                <select class="form-select" id="event-status" name="status">
                    <option value="draft" <?= ($_POST['status'] ?? 'draft') === 'draft' ? 'selected' : '' ?>>Draft</option>
                    <option value="po_open" <?= ($_POST['status'] ?? '') === 'po_open' ? 'selected' : '' ?>>Flash Sale</option>
                    <option value="public" <?= ($_POST['status'] ?? '') === 'public' ? 'selected' : '' ?>>For Sale</option>
                    <option value="cancelled" <?= ($_POST['status'] ?? '') === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                </select>
            </div>

            <div class="admin-form-two-columns">
                <div class="form-group">
                    <label class="form-label" for="po-quota">Kuota Flash Sale</label>
                    <input class="form-input" id="po-quota" type="number" name="po_quota" min="0" value="<?= old('po_quota', '0') ?>" placeholder="0 = tidak ada Flash Sale">
                    <p class="form-help">Jumlah tiket yang dialokasikan untuk Flash Sale.</p>
                </div>
                <div class="form-group">
                    <label class="form-label" for="po-open-at">Flash Sale Dibuka</label>
                    <input class="form-input" id="po-open-at" type="datetime-local" name="po_open_at" value="<?= old('po_open_at') ?>">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="public-open-at">Mulai For Sale</label>
                <input class="form-input" id="public-open-at" type="datetime-local" name="public_open_at" value="<?= old('public_open_at') ?>">
                <p class="form-help">Kosongkan jika langsung terbuka setelah Flash Sale selesai/dibatalkan.</p>
            </div>

            <div class="admin-event-form-actions">
                <a href="/pages/admin/dashboard.php" class="btn btn-outline">Batal</a>
                <button type="submit" class="btn btn-primary">Simpan Acara</button>
            </div>
        </form>
    </section>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>
