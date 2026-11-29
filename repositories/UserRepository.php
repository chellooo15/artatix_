<?php
function get_user_by_email($pdo, $email) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    return $stmt->fetch();
}

function get_user_by_id($pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function create_user($pdo, $data) {
    $hash = password_hash($data['password'], PASSWORD_DEFAULT);
    $phone = trim($data['phone'] ?? '');

    $stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash, phone, role) VALUES (?, ?, ?, ?, 'user')");
    return $stmt->execute([$data['name'], $data['email'], $hash, $phone !== '' ? $phone : null]);
}
