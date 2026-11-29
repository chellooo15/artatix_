<?php
require_once __DIR__ . '/../../config/bootstrap.php';
check_admin();
$admin_ticket_events = $pdo->query("SELECT id, name, status FROM events ORDER BY event_date DESC, id DESC")->fetchAll(PDO::FETCH_ASSOC);
$title = 'Tambah Kelas Tiket';
ob_start();
?>
<div class="container admin-create-event">
    <div class="admin-breadcrumb">
        <a href="/pages/admin/dashboard.php">Dashboard</a> / <a href="/pages/admin/dashboard.php">Kelas Tiket</a> / Tambah Baru
    </div>

    <section class="card admin-event-form-card">
        <div class="admin-event-form-heading">
            <h1>Tambah Kelas Tiket</h1>
        </div>
        <form action="/actions/admin_action.php" method="POST" class="admin-event-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="admin_create_ticket_class">

            <div class="form-group">
                <label class="form-label" for="ticket-event">Acara *</label>
                <select class="form-select" id="ticket-event" name="event_id" required>
                    <option value="">-- Pilih Acara --</option>
                    <?php foreach ($admin_ticket_events as $ticketEvent): ?>
                        <option value="<?= (int)$ticketEvent['id'] ?>" <?= (string)($_POST['event_id'] ?? '') === (string)$ticketEvent['id'] ? 'selected' : '' ?>>
                            <?= h($ticketEvent['name']) ?> (<?= h(eventStatusLabel($ticketEvent['status'])) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="ticket-name">Nama Kelas Tiket *</label>
                <input class="form-input" id="ticket-name" type="text" name="name" value="<?= old('name') ?>" placeholder="Contoh: CAT Premium, VIP Early Bird, Standing Regular" maxlength="150" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="ticket-type">Tipe Kelas *</label>
                <select class="form-select" id="ticket-type" name="class_type" required>
                    <option value="cat" <?= ($_POST['class_type'] ?? 'cat') === 'cat' ? 'selected' : '' ?>>CAT (Duduk)</option>
                    <option value="standing" <?= ($_POST['class_type'] ?? '') === 'standing' ? 'selected' : '' ?>>Festival / Standing</option>
                    <option value="vip" <?= ($_POST['class_type'] ?? '') === 'vip' ? 'selected' : '' ?>>VIP</option>
                    <option value="vvip" <?= ($_POST['class_type'] ?? '') === 'vvip' ? 'selected' : '' ?>>VVIP</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="ticket-section">Seksi / Blok / Area</label>
                <input class="form-input" id="ticket-section" type="text" name="section" value="<?= old('section') ?>" placeholder="Contoh: Blok A, VIP Area, Golden Circle" maxlength="100">
            </div>

            <div class="admin-form-two-columns">
                <div class="form-group">
                    <label class="form-label" for="ticket-price">Harga *</label>
                    <input class="form-input" id="ticket-price" type="number" name="price" min="0" step="1000" value="<?= old('price') ?>" placeholder="Contoh: 1500000" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="ticket-capacity">Kapasitas *</label>
                    <input class="form-input" id="ticket-capacity" type="number" name="capacity" min="1" value="<?= old('capacity') ?>" placeholder="Contoh: 100" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="seat-mode">Mode Kursi</label>
                <select class="form-select" id="seat-mode" name="seat_mode">
                    <option value="quantity" <?= ($_POST['seat_mode'] ?? 'quantity') === 'quantity' ? 'selected' : '' ?>>Kuantitas (tanpa pilih kursi)</option>
                    <option value="numbered" <?= ($_POST['seat_mode'] ?? '') === 'numbered' ? 'selected' : '' ?>>Nomor kursi (pilih kursi)</option>
                </select>
                <p class="form-help">Mode kursi: pembeli memilih kursi spesifik di denah.</p>
            </div>

            <div class="form-group">
                <label class="form-label" for="ticket-description">Deskripsi</label>
                <textarea class="form-textarea" id="ticket-description" name="description" placeholder="Deskripsi singkat kelas tiket ini"><?= old('description') ?></textarea>
            </div>

            <div class="form-group">
                <label class="form-label" for="ticket-benefits">Benefit / Fasilitas (satu per baris)</label>
                <textarea class="form-textarea admin-benefits-textarea" id="ticket-benefits" name="benefits" placeholder="Contoh:&#10;Akses masuk prioritas&#10;Makanan & minuman gratis&#10;Merchandise eksklusif"><?= old('benefits') ?></textarea>
                <p class="form-help">Pisahkan setiap benefit dengan baris baru (Enter).</p>
            </div>

            <div class="form-group admin-checkbox-group">
                <label><input type="checkbox" name="is_active" value="1" <?= !isset($_POST['action']) || isset($_POST['is_active']) ? 'checked' : '' ?>> Aktifkan kelas tiket ini</label>
            </div>

            <div class="admin-event-form-actions">
                <a href="/pages/admin/dashboard.php" class="btn btn-outline">Batal</a>
                <button type="submit" class="btn btn-primary">Simpan Kelas Tiket</button>
            </div>
        </form>
    </section>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>
