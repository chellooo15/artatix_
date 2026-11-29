<?php
require_once __DIR__ . '/../../config/bootstrap.php';
check_admin();
$admin_flash_events = $pdo->query("SELECT id, name, status FROM events WHERE status IN ('draft', 'po_open') ORDER BY event_date DESC, id DESC")->fetchAll(PDO::FETCH_ASSOC);
$title = 'Buat Kode Flash Sale';
ob_start();
?>
<div class="container admin-create-event">
    <div class="admin-breadcrumb">
        <a href="/pages/admin/dashboard.php">Dashboard</a> / <a href="/pages/admin/dashboard.php">Kode Flash Sale</a> / Buat Baru
    </div>

    <section class="card admin-event-form-card admin-flash-form-card">
        <div class="admin-event-form-heading">
            <h1>Buat Kode Flash Sale</h1>
        </div>
        <form action="/actions/admin_action.php" method="POST" class="admin-event-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="admin_create_flash_code">

            <div class="form-group">
                <label class="form-label" for="flash-event">Acara *</label>
                <select class="form-select" id="flash-event" name="event_id" required>
                    <option value="">-- Pilih Acara --</option>
                    <?php foreach ($admin_flash_events as $flashEvent): ?>
                        <option value="<?= (int)$flashEvent['id'] ?>" <?= (string)($_POST['event_id'] ?? '') === (string)$flashEvent['id'] ? 'selected' : '' ?>>
                            <?= h($flashEvent['name']) ?> (<?= h(eventStatusLabel($flashEvent['status'])) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <p class="form-help">Hanya acara dengan status Draft atau Flash Sale yang ditampilkan.</p>
            </div>

            <div class="form-group">
                <label class="form-label" for="flash-code">Kode Flash Sale *</label>
                <div class="admin-code-input-row">
                    <input class="form-input" id="flash-code" type="text" name="code" value="<?= old('code') ?>" placeholder="CONTOH: FS-ABCD12" maxlength="50" required>
                    <button class="btn btn-outline" type="button" id="generate-flash-code">Generate</button>
                </div>
                <p class="form-help">Kode unik untuk akses Flash Sale. Bisa digenerate otomatis atau input manual.</p>
            </div>

            <div class="admin-form-two-columns">
                <div class="form-group">
                    <label class="form-label" for="flash-quota">Kuota Maksimal *</label>
                    <input class="form-input" id="flash-quota" type="number" name="quota" min="1" value="<?= old('quota') ?>" placeholder="Contoh: 100" required>
                    <p class="form-help">Jumlah maksimal tiket yang bisa dibeli dengan kode ini.</p>
                </div>
                <div class="form-group">
                    <label class="form-label" for="flash-expiry">Berlaku Sampai</label>
                    <input class="form-input" id="flash-expiry" type="datetime-local" name="expires_at" value="<?= old('expires_at') ?>">
                    <p class="form-help">Kosongkan = tidak kadaluarsa (terbatas oleh kuota saja).</p>
                </div>
            </div>

            <div class="form-group admin-checkbox-group">
                <label><input type="checkbox" name="is_active" value="1" <?= !isset($_POST['action']) || isset($_POST['is_active']) ? 'checked' : '' ?>> Aktifkan kode Flash Sale ini</label>
            </div>

            <div class="admin-event-form-actions">
                <a href="/pages/admin/dashboard.php" class="btn btn-outline">Batal</a>
                <button type="submit" class="btn btn-primary">Buat Kode Flash Sale</button>
            </div>
        </form>
    </section>
</div>

<script>
(function () {
    var button = document.getElementById('generate-flash-code');
    var input = document.getElementById('flash-code');
    if (!button || !input) return;
    button.addEventListener('click', function () {
        var chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        var code = 'FS-';
        for (var i = 0; i < 6; i++) code += chars.charAt(Math.floor(Math.random() * chars.length));
        input.value = code;
    });
})();
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>
