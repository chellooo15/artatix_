<?php
require_once __DIR__ . '/../config/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/');
}

check_login();
verify_csrf();
$action = $_POST['action'] ?? '';

if ($action === 'update_password') {
    $old = $_POST['current_password'] ?? '';
    $new = $_POST['password'] ?? '';
    $confirm = $_POST['password_confirm'] ?? '';
    $user = get_user_by_id($pdo, $_SESSION['user']['id']);

    if (!$user || !password_verify($old, $user['password_hash'] ?? '')) {
        set_flash('error', 'Password lama tidak sesuai.');
        redirect('/pages/user/settings.php');
    }

    if (strlen($new) < 8 || $new !== $confirm) {
        set_flash('error', 'Password baru minimal 8 karakter dan konfirmasi harus sama.');
        redirect('/pages/user/settings.php');
    }

    $hash = password_hash($new, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
    $stmt->execute([$hash, $_SESSION['user']['id']]);

    set_flash('success', 'Password berhasil diubah.');
    redirect('/pages/user/settings.php');
}

if ($action === 'update_profile') {
    $name = trim($_POST['name'] ?? '');

    if ($name === '') {
        set_flash('error', 'Nama wajib diisi.');
        redirect('/pages/user/settings.php');
    }

    $stmt = $pdo->prepare("UPDATE users SET name = ? WHERE id = ?");
    $stmt->execute([$name, $_SESSION['user']['id']]);
    $_SESSION['user']['name'] = $name;
    set_flash('success', 'Profil berhasil diperbarui.');
}

redirect('/pages/user/settings.php');
