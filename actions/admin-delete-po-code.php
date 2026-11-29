<?php
require_once __DIR__ . '/../config/bootstrap.php';
check_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/admin/po-codes.php');
}

verify_csrf();
$id = (int)($_POST['id'] ?? 0);

if ($id < 1) {
    set_flash('error', 'Kode Flash Sale tidak valid.');
    redirect('/pages/admin/po-codes.php');
}

try {
    $stmt = $pdo->prepare("DELETE FROM po_accesses WHERE id = ?");
    $stmt->execute([$id]);
    set_flash($stmt->rowCount() ? 'success' : 'error',
        $stmt->rowCount() ? 'Kode Flash Sale berhasil dihapus.' : 'Kode Flash Sale tidak ditemukan.');
} catch (PDOException $e) {
    error_log($e->getMessage());
    set_flash('error', 'Kode Flash Sale gagal dihapus.');
}
redirect('/pages/admin/po-codes.php');
