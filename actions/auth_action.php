<?php
require_once __DIR__ . '/../config/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/');
}

verify_csrf();
$action = $_POST['action'] ?? '';

if ($action === 'login') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        set_flash('error', 'Email dan password wajib diisi.');
        redirect('/pages/auth/login.php');
    }

    $user = get_user_by_email($pdo, $email);

    if ($user && !empty($user['password_hash']) && password_verify($password, $user['password_hash'])) {
        unset($user['password_hash']);
        $_SESSION['user'] = $user;
        set_flash('success', 'Login berhasil.');

        $redirect = $_POST['redirect'] ?? '';
        if ($redirect !== '' && str_starts_with($redirect, '/') && !str_starts_with($redirect, '//')) {
            redirect($redirect);
        }
        redirect('/');
    }

    set_flash('error', 'Email atau password salah.');
    redirect('/pages/auth/login.php');
}

if ($action === 'register') {
    $data = [
        'name' => trim($_POST['name'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'phone' => trim($_POST['phone'] ?? ''),
        'password' => $_POST['password'] ?? ''
    ];

    $errors = validate_required($data, ['name' => 'Nama', 'email' => 'Email', 'password' => 'Password']);
    $errors = array_merge($errors, validate_email($data['email']), validate_min_length($data['password'], 8, 'Password'));

    if (get_user_by_email($pdo, $data['email'])) {
        $errors[] = 'Email sudah terdaftar.';
    }

    if (($_POST['password_confirm'] ?? '') !== $data['password']) {
        $errors[] = 'Konfirmasi password tidak sama.';
    }

    if ($errors) {
        set_flash('error', implode(' ', $errors));
        redirect('/pages/auth/register.php');
    }

    create_user($pdo, $data);
    set_flash('success', 'Pendaftaran berhasil. Silakan login.');
    redirect('/pages/auth/login.php');
}

if ($action === 'logout') {
    $_SESSION = [];
    session_destroy();
    header('Location: /');
    exit;
}

redirect('/');
