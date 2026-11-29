<?php
require_once __DIR__ . '/../config/bootstrap.php';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirect('/');
}

check_login();
verify_csrf();

$event_id = (int)($_POST['event_id'] ?? 0);
$class_id = (int)($_POST['ticket_class_id'] ?? 0);
$quantity = (int)($_POST['quantity'] ?? 1);

if ($event_id < 1 || $class_id < 1 || $quantity < 1 || $quantity > 10) {
    set_flash('error', 'Data pemesanan tidak valid.');
    redirect('/pages/events/list.php');
}

$event = get_event($pdo, $event_id);
if (!$event || !in_array($event['status'] ?? '', ['po_open', 'public'], true)) {
    set_flash('error', 'Acara belum tersedia untuk pembelian tiket.');
    redirect('/pages/events/show.php?id=' . $event_id);
}

try {
    $pdo->beginTransaction();

    // Kunci baris kategori tiket agar stok tidak berubah di tengah proses checkout.
    $classStmt = $pdo->prepare(
        'SELECT * FROM ticket_classes
         WHERE id = ? AND event_id = ? AND is_active = 1
         FOR UPDATE'
    );
    $classStmt->execute([$class_id, $event_id]);
    $ticket = $classStmt->fetch();

    if (!$ticket) {
        throw new RuntimeException('Kategori tiket tidak ditemukan atau tidak aktif.');
    }

    $unitPrice = (float)$ticket['price'];
    $subtotal = $unitPrice * $quantity;

    // Cegah pemesanan melebihi kapasitas kategori tiket.
    $capacity = (int)($ticket['capacity'] ?? 0);
    $soldCount = (int)($ticket['sold_count'] ?? 0);
    if ($capacity > 0 && ($capacity - $soldCount) < $quantity) {
        throw new RuntimeException('Stok tiket tidak mencukupi.');
    }

    // orders menggunakan total_amount, bukan price.
    $orderStmt = $pdo->prepare(
        "INSERT INTO orders (user_id, event_id, total_amount, status, expires_at)
         VALUES (?, ?, ?, 'pending', DATE_ADD(NOW(), INTERVAL 2 HOUR))"
    );
    $orderStmt->execute([
        (int)$_SESSION['user']['id'],
        $event_id,
        $subtotal
    ]);

    $order_id = (int)$pdo->lastInsertId();

    // order_items menggunakan unit_price dan subtotal, bukan price.
    $itemStmt = $pdo->prepare(
        'INSERT INTO order_items
            (order_id, ticket_class_id, quantity, unit_price, subtotal)
         VALUES (?, ?, ?, ?, ?)'
    );
    $itemStmt->execute([
        $order_id,
        $class_id,
        $quantity,
        $unitPrice,
        $subtotal
    ]);

    $pdo->commit();

    $_SESSION['last_order_id'] = $order_id;
    redirect('/pages/success.php');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Artatix checkout: ' . $e->getMessage());
    set_flash('error', $e instanceof RuntimeException
        ? $e->getMessage()
        : 'Pesanan gagal dibuat. Silakan coba kembali.');
    redirect('/pages/events/show.php?id=' . $event_id);
}
