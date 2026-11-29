<?php
require_once __DIR__ . '/../config/bootstrap.php';
check_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/admin/venues.php');
}

verify_csrf();
$action = $_POST['action'] ?? '';
$uploadDirectory = __DIR__ . '/../public/uploads';

function venue_upload_image($file, $uploadDirectory) {
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('Gambar venue gagal diunggah atau ukurannya melebihi 5MB.');
    }

    $imageInfo = getimagesize($file['tmp_name']);
    $mime = $imageInfo['mime'] ?? '';
    $allowedTypes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    if (!$imageInfo || !isset($allowedTypes[$mime])) {
        throw new RuntimeException('Gambar venue harus berupa JPG, PNG, atau WebP.');
    }

    if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true)) {
        throw new RuntimeException('Folder upload tidak dapat dibuat.');
    }

    $imageName = 'venue_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $allowedTypes[$mime];
    if (!move_uploaded_file($file['tmp_name'], $uploadDirectory . '/' . $imageName)) {
        throw new RuntimeException('Gambar venue gagal disimpan.');
    }

    return $imageName;
}

if ($action === 'update_venue') {
    $venueId = (int)($_POST['venue_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $capacityInput = trim($_POST['capacity'] ?? '');
    $capacity = $capacityInput === '' ? null : (int)$capacityInput;

    if ($venueId < 1 || $name === '' || $city === '' || ($capacityInput !== '' && $capacity < 1)) {
        set_flash('error', 'Nama venue dan kota wajib diisi. Kapasitas harus lebih dari 0.');
        redirect('/pages/admin/venue-edit.php?id=' . $venueId);
    }

    $stmt = $pdo->prepare("SELECT image FROM venues WHERE id = ? LIMIT 1");
    $stmt->execute([$venueId]);
    $currentImage = $stmt->fetchColumn();

    if ($currentImage === false) {
        set_flash('error', 'Venue tidak ditemukan.');
        redirect('/pages/admin/venues.php');
    }

    $newImage = null;
    try {
        $newImage = venue_upload_image($_FILES['image'] ?? null, $uploadDirectory);
        $imageToSave = $newImage ?: $currentImage;

        $stmt = $pdo->prepare("UPDATE venues
                               SET name = ?, address = ?, city = ?, capacity = ?, image = ?
                               WHERE id = ?");
        $stmt->execute([
            $name,
            $address !== '' ? $address : null,
            $city,
            $capacity,
            $imageToSave,
            $venueId
        ]);

        if ($newImage && $currentImage && is_file($uploadDirectory . '/' . basename($currentImage))) {
            unlink($uploadDirectory . '/' . basename($currentImage));
        }

        set_flash('success', 'Venue berhasil diperbarui.');
        redirect('/pages/admin/venues.php');
    } catch (Throwable $e) {
        if ($newImage && is_file($uploadDirectory . '/' . $newImage)) {
            unlink($uploadDirectory . '/' . $newImage);
        }
        error_log('Artatix update venue: ' . $e->getMessage());
        set_flash('error', $e instanceof RuntimeException ? $e->getMessage() : 'Venue gagal diperbarui.');
        redirect('/pages/admin/venue-edit.php?id=' . $venueId);
    }
}

if ($action === 'delete_venue') {
    $venueId = (int)($_POST['venue_id'] ?? 0);

    if ($venueId < 1) {
        set_flash('error', 'Venue tidak valid.');
        redirect('/pages/admin/venues.php');
    }

    $stmt = $pdo->prepare("SELECT v.image, COUNT(e.id) AS total_events
                           FROM venues v
                           LEFT JOIN events e ON e.venue_id = v.id
                           WHERE v.id = ?
                           GROUP BY v.id, v.image");
    $stmt->execute([$venueId]);
    $venue = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$venue) {
        set_flash('error', 'Venue tidak ditemukan.');
        redirect('/pages/admin/venues.php');
    }

    if ((int)$venue['total_events'] > 0) {
        set_flash('error', 'Venue tidak dapat dihapus karena masih digunakan oleh acara.');
        redirect('/pages/admin/venues.php');
    }

    try {
        $stmt = $pdo->prepare("DELETE FROM venues WHERE id = ?");
        $stmt->execute([$venueId]);

        if (!empty($venue['image']) && is_file($uploadDirectory . '/' . basename($venue['image']))) {
            unlink($uploadDirectory . '/' . basename($venue['image']));
        }

        set_flash('success', 'Venue berhasil dihapus.');
    } catch (PDOException $e) {
        error_log('Artatix delete venue: ' . $e->getMessage());
        set_flash('error', 'Venue gagal dihapus.');
    }

    redirect('/pages/admin/venues.php');
}

set_flash('error', 'Aksi venue tidak dikenali.');
redirect('/pages/admin/venues.php');
?>
