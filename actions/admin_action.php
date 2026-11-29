<?php
require_once __DIR__ . '/../config/bootstrap.php';
// ADMIN CREATE ACTIONS: event, ticket class, flash sale code, and venue.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/admin/dashboard.php');
}

check_admin();
verify_csrf();

$action = $_POST['action'] ?? '';

if ($action === 'admin_create_event') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $eventDate = trim($_POST['event_date'] ?? '');
    $eventTime = trim($_POST['event_time'] ?? '');
    $venueId = (int)($_POST['venue_id'] ?? 0);
    $status = $_POST['status'] ?? 'draft';
    $poQuota = (int)($_POST['po_quota'] ?? 0);
    $poOpenAt = trim($_POST['po_open_at'] ?? '');
    $publicOpenAt = trim($_POST['public_open_at'] ?? '');

    if ($name === '' || $eventDate === '' || $eventTime === '') {
        set_flash('error', 'Nama acara, tanggal, dan waktu acara wajib diisi.');
        redirect('/pages/admin/event-create.php');
    }

    $validDate = DateTime::createFromFormat('Y-m-d', $eventDate);
    $validTime = DateTime::createFromFormat('H:i', $eventTime);
    if (!$validDate || $validDate->format('Y-m-d') !== $eventDate || !$validTime) {
        set_flash('error', 'Tanggal atau waktu acara tidak valid.');
        redirect('/pages/admin/event-create.php');
    }

    if (!in_array($status, ['draft', 'po_open', 'public', 'cancelled'], true) || $poQuota < 0) {
        set_flash('error', 'Status atau kuota acara tidak valid.');
        redirect('/pages/admin/event-create.php');
    }

    if ($venueId > 0) {
        $venueCheck = $pdo->prepare('SELECT id FROM venues WHERE id = ? LIMIT 1');
        $venueCheck->execute([$venueId]);
        if (!$venueCheck->fetchColumn()) {
            set_flash('error', 'Venue yang dipilih tidak ditemukan.');
            redirect('/pages/admin/event-create.php');
        }
    } else {
        $venueId = null;
    }

    $poOpenAtValue = null;
    $publicOpenAtValue = null;
    if ($poOpenAt !== '') {
        $poOpenAtDate = DateTime::createFromFormat('Y-m-d\TH:i', $poOpenAt);
        if (!$poOpenAtDate) {
            set_flash('error', 'Waktu pembukaan Flash Sale tidak valid.');
            redirect('/pages/admin/event-create.php');
        }
        $poOpenAtValue = $poOpenAtDate->format('Y-m-d H:i:s');
    }
    if ($publicOpenAt !== '') {
        $publicOpenAtDate = DateTime::createFromFormat('Y-m-d\TH:i', $publicOpenAt);
        if (!$publicOpenAtDate) {
            set_flash('error', 'Waktu mulai For Sale tidak valid.');
            redirect('/pages/admin/event-create.php');
        }
        $publicOpenAtValue = $publicOpenAtDate->format('Y-m-d H:i:s');
    }

    $bannerName = null;
    if (isset($_FILES['banner_image']) && $_FILES['banner_image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['banner_image'];
        if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024) {
            set_flash('error', 'Banner gagal diunggah atau ukurannya melebihi 5MB.');
            redirect('/pages/admin/event-create.php');
        }

        $imageInfo = getimagesize($file['tmp_name']);
        $mime = $imageInfo['mime'] ?? '';
        $allowedTypes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!$imageInfo || !isset($allowedTypes[$mime])) {
            set_flash('error', 'Banner harus berupa gambar JPG, PNG, atau WebP.');
            redirect('/pages/admin/event-create.php');
        }

        $uploadDirectory = __DIR__ . '/../public/uploads';
        if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true)) {
            set_flash('error', 'Folder upload tidak dapat dibuat.');
            redirect('/pages/admin/event-create.php');
        }

        $bannerName = 'event_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $allowedTypes[$mime];
        if (!move_uploaded_file($file['tmp_name'], $uploadDirectory . '/' . $bannerName)) {
            set_flash('error', 'Banner gagal disimpan.');
            redirect('/pages/admin/event-create.php');
        }
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO events
            (name, description, event_date, event_time, venue_id, status, po_quota, po_open_at, public_open_at, banner_image, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())");
        $stmt->execute([
            $name,
            $description !== '' ? $description : null,
            $eventDate,
            $eventTime,
            $venueId,
            $status,
            $poQuota,
            $poOpenAtValue,
            $publicOpenAtValue,
            $bannerName
        ]);

        set_flash('success', 'Acara berhasil dibuat dan disimpan ke database.');
        redirect('/pages/admin/dashboard.php');
    } catch (PDOException $e) {
        if ($bannerName && is_file(__DIR__ . '/../public/uploads/' . $bannerName)) {
            unlink(__DIR__ . '/../public/uploads/' . $bannerName);
        }
        set_flash('error', 'Acara gagal disimpan. Periksa kembali struktur tabel events di database.');
        redirect('/pages/admin/event-create.php');
    }
}

if ($action === 'admin_create_ticket_class') {
    $eventId = (int)($_POST['event_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $classType = strtolower(trim($_POST['class_type'] ?? ''));
    $section = trim($_POST['section'] ?? '');
    $price = (float)($_POST['price'] ?? -1);
    $capacity = (int)($_POST['capacity'] ?? 0);
    $seatMode = $_POST['seat_mode'] ?? 'quantity';
    $description = trim($_POST['description'] ?? '');
    $benefits = trim($_POST['benefits'] ?? '');
    $isActive = isset($_POST['is_active']) ? 1 : 0;

    if ($eventId < 1 || $name === '' || !in_array($classType, ['cat', 'standing', 'vip', 'vvip'], true)
        || $price < 0 || $capacity < 1 || !in_array($seatMode, ['quantity', 'numbered'], true)) {
        set_flash('error', 'Lengkapi data kelas tiket dengan benar.');
        redirect('/pages/admin/ticket-class-create.php');
    }

    $eventCheck = $pdo->prepare('SELECT id FROM events WHERE id = ? LIMIT 1');
    $eventCheck->execute([$eventId]);
    if (!$eventCheck->fetchColumn()) {
        set_flash('error', 'Acara yang dipilih tidak ditemukan.');
        redirect('/pages/admin/ticket-class-create.php');
    }

    try {
        $columns = $pdo->query('SHOW COLUMNS FROM ticket_classes')->fetchAll(PDO::FETCH_ASSOC);
        $availableColumns = [];
        foreach ($columns as $column) $availableColumns[] = $column['Field'];

        $data = [
            'event_id' => $eventId,
            'name' => $name,
            'class_type' => $classType,
            'section' => $section !== '' ? $section : null,
            'price' => $price,
            'description' => $description !== '' ? $description : null,
            'benefits' => $benefits !== '' ? $benefits : null,
            'capacity' => $capacity,
            'seat_mode' => $seatMode,
            'seat_layout' => null,
            'sold_count' => 0,
            'is_active' => $isActive,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];

        $insertData = [];
        foreach ($data as $column => $value) {
            if (in_array($column, $availableColumns, true)) $insertData[$column] = $value;
        }

        foreach (['event_id', 'name', 'class_type', 'price', 'capacity'] as $requiredColumn) {
            if (!array_key_exists($requiredColumn, $insertData)) {
                throw new RuntimeException('Kolom ' . $requiredColumn . ' tidak ditemukan pada tabel ticket_classes.');
            }
        }

        $columnNames = array_keys($insertData);
        $quotedColumns = array_map(function ($column) { return '`' . $column . '`'; }, $columnNames);
        $placeholders = array_fill(0, count($columnNames), '?');
        $sql = 'INSERT INTO ticket_classes (' . implode(', ', $quotedColumns) . ') VALUES (' . implode(', ', $placeholders) . ')';
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array_values($insertData));

        set_flash('success', 'Kelas tiket berhasil ditambahkan.');
        redirect('/pages/admin/dashboard.php');
    } catch (Throwable $e) {
        error_log('Artatix create ticket class: ' . $e->getMessage());
        set_flash('error', 'Kelas tiket gagal disimpan. Periksa struktur tabel ticket_classes.');
        redirect('/pages/admin/ticket-class-create.php');
    }
}

if ($action === 'admin_create_flash_code') {
    $eventId = (int)($_POST['event_id'] ?? 0);
    $code = strtoupper(trim($_POST['code'] ?? ''));
    $quota = (int)($_POST['quota'] ?? 0);
    $expiresAt = trim($_POST['expires_at'] ?? '');
    $isActive = isset($_POST['is_active']) ? 1 : 0;

    if ($eventId < 1 || !preg_match('/^[A-Z0-9][A-Z0-9-]{3,49}$/', $code) || $quota < 1) {
        set_flash('error', 'Kode Flash Sale, acara, atau kuota tidak valid.');
        redirect('/pages/admin/flash-sale-create.php');
    }

    $eventCheck = $pdo->prepare("SELECT id FROM events WHERE id = ? AND status IN ('draft', 'po_open') LIMIT 1");
    $eventCheck->execute([$eventId]);
    if (!$eventCheck->fetchColumn()) {
        set_flash('error', 'Pilih acara dengan status Draft atau Flash Sale.');
        redirect('/pages/admin/flash-sale-create.php');
    }

    $expiresAtValue = null;
    if ($expiresAt !== '') {
        $expiryDate = DateTime::createFromFormat('Y-m-d\TH:i', $expiresAt);
        if (!$expiryDate) {
            set_flash('error', 'Tanggal kedaluwarsa tidak valid.');
            redirect('/pages/admin/flash-sale-create.php');
        }
        $expiresAtValue = $expiryDate->format('Y-m-d H:i:s');
    }

    try {
        $columns = $pdo->query('SHOW COLUMNS FROM po_accesses')->fetchAll(PDO::FETCH_ASSOC);
        $availableColumns = [];
        foreach ($columns as $column) $availableColumns[] = $column['Field'];

        $codeColumn = '';
        foreach (['code', 'po_code', 'access_code', 'flash_code'] as $candidate) {
            if (in_array($candidate, $availableColumns, true)) {
                $codeColumn = $candidate;
                break;
            }
        }
        $quotaColumn = '';
        foreach (['quota', 'max_uses', 'max_usage', 'max_quota', 'quantity'] as $candidate) {
            if (in_array($candidate, $availableColumns, true)) {
                $quotaColumn = $candidate;
                break;
            }
        }

        if ($codeColumn === '' || !in_array('event_id', $availableColumns, true) || $quotaColumn === '') {
            throw new RuntimeException('Kolom kode, event_id, atau kuota tidak ditemukan pada tabel po_accesses.');
        }

        $duplicate = $pdo->prepare('SELECT COUNT(*) FROM po_accesses WHERE `' . $codeColumn . '` = ?');
        $duplicate->execute([$code]);
        if ((int)$duplicate->fetchColumn() > 0) {
            set_flash('error', 'Kode Flash Sale sudah digunakan. Silakan generate kode lain.');
            redirect('/pages/admin/flash-sale-create.php');
        }

        $data = [
            'event_id' => $eventId,
            $codeColumn => $code,
            $quotaColumn => $quota,
            'used_count' => 0,
            'usage_count' => 0,
            'expires_at' => $expiresAtValue,
            'valid_until' => $expiresAtValue,
            'is_active' => $isActive,
            'active' => $isActive,
            'status' => $isActive ? 'active' : 'inactive',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];

        $insertData = [];
        foreach ($data as $column => $value) {
            if (in_array($column, $availableColumns, true) && !array_key_exists($column, $insertData)) {
                $insertData[$column] = $value;
            }
        }

        $columnNames = array_keys($insertData);
        $quotedColumns = array_map(function ($column) { return '`' . $column . '`'; }, $columnNames);
        $placeholders = array_fill(0, count($columnNames), '?');
        $sql = 'INSERT INTO po_accesses (' . implode(', ', $quotedColumns) . ') VALUES (' . implode(', ', $placeholders) . ')';
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array_values($insertData));

        set_flash('success', 'Kode Flash Sale berhasil dibuat.');
        redirect('/pages/admin/dashboard.php');
    } catch (Throwable $e) {
        error_log('Artatix create flash code: ' . $e->getMessage());
        set_flash('error', 'Kode Flash Sale gagal disimpan. Periksa struktur tabel po_accesses dan nama kolom kode/kuota.');
        redirect('/pages/admin/flash-sale-create.php');
    }
}


if ($action === 'admin_create_venue') {
    $name = trim($_POST['name'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $capacityInput = trim($_POST['capacity'] ?? '');
    $capacity = $capacityInput === '' ? null : (int)$capacityInput;

    if ($name === '' || $city === '' || ($capacityInput !== '' && $capacity < 1)) {
        set_flash('error', 'Nama venue dan kota wajib diisi. Kapasitas harus lebih dari 0.');
        redirect('/pages/admin/venue-create.php');
    }

    $imageName = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['image'];
        if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024) {
            set_flash('error', 'Gambar venue gagal diunggah atau ukurannya melebihi 5MB.');
            redirect('/pages/admin/venue-create.php');
        }

        $imageInfo = getimagesize($file['tmp_name']);
        $mime = $imageInfo['mime'] ?? '';
        $allowedTypes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!$imageInfo || !isset($allowedTypes[$mime])) {
            set_flash('error', 'Gambar venue harus berupa JPG, PNG, atau WebP.');
            redirect('/pages/admin/venue-create.php');
        }

        $uploadDirectory = __DIR__ . '/../public/uploads';
        if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true)) {
            set_flash('error', 'Folder upload tidak dapat dibuat.');
            redirect('/pages/admin/venue-create.php');
        }

        $imageName = 'venue_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $allowedTypes[$mime];
        if (!move_uploaded_file($file['tmp_name'], $uploadDirectory . '/' . $imageName)) {
            set_flash('error', 'Gambar venue gagal disimpan.');
            redirect('/pages/admin/venue-create.php');
        }
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO venues (name, address, city, capacity, image, created_at)
            VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->execute([
            $name,
            $address !== '' ? $address : null,
            $city,
            $capacity,
            $imageName
        ]);

        set_flash('success', 'Venue berhasil ditambahkan.');
        redirect('/pages/admin/dashboard.php');
    } catch (PDOException $e) {
        if ($imageName && is_file(__DIR__ . '/../public/uploads/' . $imageName)) {
            unlink(__DIR__ . '/../public/uploads/' . $imageName);
        }
        error_log('Artatix create venue: ' . $e->getMessage());
        set_flash('error', 'Venue gagal disimpan. Periksa struktur tabel venues di database.');
        redirect('/pages/admin/venue-create.php');
    }
}

set_flash('error', 'Aksi admin tidak dikenali.');
redirect('/pages/admin/dashboard.php');
