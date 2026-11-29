<?php
function h($value) { return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8'); }
function e($value) { return h($value); }
function url($path = '') {
    $path = '/' . ltrim((string)$path, '/');
    return $path === '/index.php' ? '/' : $path;
}
function asset($path) {
    $path = ltrim((string)$path, '/');
    if ($path === 'css/app.css') return '/public/css/app.css';
    if ($path === 'js/app.js') return '/public/js/app.js';
    return '/public/' . $path;
}
function isCurrentPath($path) {
    $current = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    return rtrim($current, '/') === rtrim($path, '/') || ($path === '/' && $current === '/');
}
function redirect($path) { header('Location: ' . $path); exit; }
function set_flash($type, $message) { $_SESSION['flash'] = ['type' => $type, 'message' => $message]; }
function get_flash() { $flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $flash; }
function csrf_token() { if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); return $_SESSION['csrf_token']; }
function csrf_field() { return '<input type="hidden" name="_token" value="' . h(csrf_token()) . '">'; }
function csrfField() { return csrf_field(); }
function verify_csrf() { if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['_token'] ?? '')) { http_response_code(403); die('Permintaan tidak valid.'); } }
function is_login() { return !empty($_SESSION['user']); }
function current_user() { return $_SESSION['user'] ?? null; }
function is_admin() { return (current_user()['role'] ?? '') === 'admin'; }
function format_rupiah($amount) { return 'Rp ' . number_format((float)$amount, 0, ',', '.'); }
function format_date($date) { return $date ? date('d-m-Y', strtotime($date)) : '-'; }
function formatRupiah($amount) { return format_rupiah($amount); }
function formatDate($date) { return format_date($date); }
function old($key, $default = '') { return h($_POST[$key] ?? $_GET[$key] ?? $default); }
function eventStatusLabel($status) {
    $labels = ['draft'=>'Draft','po_open'=>'Flash Sale','public'=>'For Sale','cancelled'=>'Cancelled'];
    return $labels[$status] ?? ucfirst((string)$status);
}
function eventBannerUrl($image) {
    if (!$image) return asset('uploads/default-event.webp');
    return asset('uploads/' . basename($image));
}
function ticket_type_label($type) {
    $labels = ['cat'=>'CAT (Duduk)','standing'=>'Festival / Standing','vip'=>'VIP','vvip'=>'VVIP'];
    return $labels[$type] ?? ucfirst((string)$type);
}
