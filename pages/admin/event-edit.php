<?php
require_once __DIR__ . '/../../config/bootstrap.php';
check_admin();

$eventId = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM events WHERE id = ? LIMIT 1");
$stmt->execute([$eventId]);
$event = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$event) {
    set_flash('error', 'Acara tidak ditemukan.');
    redirect('/pages/admin/events.php');
}
$venues = get_venues($pdo);
$title = 'Edit Acara';
ob_start();
?>
<div class="container admin-create-event">
    <div class="admin-breadcrumb"><a href="/pages/admin/dashboard.php">Dashboard</a> / <a href="/pages/admin/events.php">Kelola Acara</a> / Edit</div>
    <section class="card admin-event-form-card">
        <div class="admin-event-form-heading"><h1>Edit Acara</h1></div>
        <form action="/actions/event_manage_action.php" method="POST" enctype="multipart/form-data" class="admin-event-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_event">
            <input type="hidden" name="event_id" value="<?= (int)$event['id'] ?>">
            <div class="form-group">
                <label class="form-label" for="event-name">Nama Acara *</label>
                <input class="form-input" id="event-name" type="text" name="name" value="<?= h($event['name']) ?>" required maxlength="255">
            </div>
            <div class="form-group">
                <label class="form-label" for="event-description">Deskripsi</label>
                <textarea class="form-textarea" id="event-description" name="description"><?= h($event['description'] ?? '') ?></textarea>
            </div>
            <div class="admin-form-two-columns">
                <div class="form-group">
                    <label class="form-label" for="event-date">Tanggal Acara *</label>
                    <input class="form-input" id="event-date" type="date" name="event_date" value="<?= h($event['event_date']) ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="event-time">Waktu Acara *</label>
                    <input class="form-input" id="event-time" type="time" name="event_time" value="<?= h(substr((string)$event['event_time'], 0, 5)) ?>" required>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label" for="venue-id">Venue</label>
                <select class="form-select" id="venue-id" name="venue_id">
                    <option value="">-- Pilih Venue --</option>
                    <?php foreach ($venues as $venue): ?>
                        <option value="<?= (int)$venue['id'] ?>" <?= (int)$event['venue_id'] === (int)$venue['id'] ? 'selected' : '' ?>><?= h($venue['name']) ?> - <?= h($venue['city'] ?? '') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="banner-image">Ganti Banner Acara</label>
                <input class="form-input admin-file-input" id="banner-image" type="file" name="banner_image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                <p class="form-help">Kosongkan jika tidak ingin mengganti banner. Maksimal 5MB.</p>
            </div>
            <div class="admin-form-divider"></div>
            <h2 class="admin-form-section-title">Pengaturan Flash Sale</h2>
            <div class="form-group">
                <label class="form-label" for="event-status">Status Acara</label>
                <select class="form-select" id="event-status" name="status">
                    <?php foreach (['draft'=>'Draft','po_open'=>'Flash Sale','public'=>'For Sale','cancelled'=>'Cancelled'] as $value=>$label): ?>
                        <option value="<?= h($value) ?>" <?= $event['status'] === $value ? 'selected' : '' ?>><?= h($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="admin-form-two-columns">
                <div class="form-group">
                    <label class="form-label" for="po-quota">Kuota Flash Sale</label>
                    <input class="form-input" id="po-quota" type="number" name="po_quota" min="0" value="<?= (int)$event['po_quota'] ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" for="po-open-at">Flash Sale Dibuka</label>
                    <input class="form-input" id="po-open-at" type="datetime-local" name="po_open_at" value="<?= !empty($event['po_open_at']) ? h(date('Y-m-d\TH:i', strtotime($event['po_open_at']))) : '' ?>">
                </div>
            </div>
            <div class="form-group">
                <label class="form-label" for="public-open-at">Mulai For Sale</label>
                <input class="form-input" id="public-open-at" type="datetime-local" name="public_open_at" value="<?= !empty($event['public_open_at']) ? h(date('Y-m-d\TH:i', strtotime($event['public_open_at']))) : '' ?>">
            </div>
            <div class="admin-event-form-actions">
                <a href="/pages/admin/events.php" class="btn btn-outline">Batal</a>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </section>
</div>
<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>
