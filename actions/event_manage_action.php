<?php
require_once __DIR__ . '/../config/bootstrap.php';
check_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/admin/events.php');
}
verify_csrf();

$action = $_POST['action'] ?? '';
$eventId = (int)($_POST['event_id'] ?? 0);

if ($eventId < 1) {
    set_flash('error', 'ID acara tidak valid.');
    redirect('/pages/admin/events.php');
}

if ($action === 'delete_event') {
    try {
        $check = $pdo->prepare("SELECT
            (SELECT COUNT(*) FROM orders WHERE event_id = ?) AS order_count,
            (SELECT COUNT(*) FROM ticket_classes WHERE event_id = ?) AS class_count");
        $check->execute([$eventId, $eventId]);
        $related = $check->fetch(PDO::FETCH_ASSOC);

        if (!$related) {
            set_flash('error', 'Acara tidak ditemukan.');
        } elseif ((int)$related['order_count'] > 0 || (int)$related['class_count'] > 0) {
            set_flash('error', 'Acara tidak dapat dihapus karena sudah memiliki pesanan atau kelas tiket.');
        } else {
            $delete = $pdo->prepare("DELETE FROM events WHERE id = ?");
            $delete->execute([$eventId]);
            set_flash($delete->rowCount() ? 'success' : 'error',
                $delete->rowCount() ? 'Acara berhasil dihapus.' : 'Acara tidak ditemukan.');
        }
    } catch (PDOException $e) {
        error_log('Artatix delete event: ' . $e->getMessage());
        set_flash('error', 'Acara gagal dihapus. Periksa relasi data acara.');
    }
    redirect('/pages/admin/events.php');
}

if ($action === 'update_event') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $eventDate = trim($_POST['event_date'] ?? '');
    $eventTime = trim($_POST['event_time'] ?? '');
    $venueId = (int)($_POST['venue_id'] ?? 0);
    $status = $_POST['status'] ?? 'draft';
    $poQuota = (int)($_POST['po_quota'] ?? 0);
    $poOpenAt = trim($_POST['po_open_at'] ?? '');
    $publicOpenAt = trim($_POST['public_open_at'] ?? '');

    $back = '/pages/admin/event-edit.php?id=' . $eventId;
    if ($name === '' || $eventDate === '' || $eventTime === '' ||
        !in_array($status, ['draft', 'po_open', 'public', 'cancelled'], true) || $poQuota < 0) {
        set_flash('error', 'Lengkapi data acara dengan benar.');
        redirect($back);
    }

    $validDate = DateTime::createFromFormat('Y-m-d', $eventDate);
    $validTime = DateTime::createFromFormat('H:i', $eventTime);
    if (!$validDate || $validDate->format('Y-m-d') !== $eventDate || !$validTime) {
        set_flash('error', 'Tanggal atau waktu acara tidak valid.');
        redirect($back);
    }

    $venueId = $venueId > 0 ? $venueId : null;
    if ($venueId !== null) {
        $venueCheck = $pdo->prepare("SELECT id FROM venues WHERE id = ? LIMIT 1");
        $venueCheck->execute([$venueId]);
        if (!$venueCheck->fetchColumn()) {
            set_flash('error', 'Venue tidak ditemukan.');
            redirect($back);
        }
    }

    $poOpenAtValue = null;
    $publicOpenAtValue = null;
    foreach (['po_open_at' => $poOpenAt, 'public_open_at' => $publicOpenAt] as $field => $value) {
        if ($value !== '') {
            $date = DateTime::createFromFormat('Y-m-d\TH:i', $value);
            if (!$date) {
                set_flash('error', 'Jadwal pembukaan acara tidak valid.');
                redirect($back);
            }
            if ($field === 'po_open_at') $poOpenAtValue = $date->format('Y-m-d H:i:s');
            if ($field === 'public_open_at') $publicOpenAtValue = $date->format('Y-m-d H:i:s');
        }
    }

    $bannerName = null;
    if (isset($_FILES['banner_image']) && $_FILES['banner_image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['banner_image'];
        if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024) {
            set_flash('error', 'Banner gagal diunggah atau ukurannya melebihi 5MB.');
            redirect($back);
        }
        $imageInfo = getimagesize($file['tmp_name']);
        $mime = $imageInfo['mime'] ?? '';
        $allowed = ['image/jpeg'=>'jpg', 'image/png'=>'png', 'image/webp'=>'webp'];
        if (!$imageInfo || !isset($allowed[$mime])) {
            set_flash('error', 'Banner harus JPG, PNG, atau WebP.');
            redirect($back);
        }
        $uploadDirectory = __DIR__ . '/../public/uploads';
        $bannerName = 'event_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
        if (!move_uploaded_file($file['tmp_name'], $uploadDirectory . '/' . $bannerName)) {
            set_flash('error', 'Banner gagal disimpan.');
            redirect($back);
        }
    }

    try {
        $sql = "UPDATE events SET name = ?, description = ?, event_date = ?, event_time = ?,
                venue_id = ?, status = ?, po_quota = ?, po_open_at = ?, public_open_at = ?, updated_at = NOW()";
        $params = [$name, $description !== '' ? $description : null, $eventDate, $eventTime,
                   $venueId, $status, $poQuota, $poOpenAtValue, $publicOpenAtValue];
        if ($bannerName !== null) {
            $sql .= ", banner_image = ?";
            $params[] = $bannerName;
        }
        $sql .= " WHERE id = ?";
        $params[] = $eventId;
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        set_flash('success', 'Data acara berhasil diperbarui.');
        redirect('/pages/admin/events.php');
    } catch (PDOException $e) {
        error_log('Artatix update event: ' . $e->getMessage());
        set_flash('error', 'Data acara gagal diperbarui.');
        redirect($back);
    }
}

set_flash('error', 'Aksi acara tidak dikenali.');
redirect('/pages/admin/events.php');
