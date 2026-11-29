<?php
function check_login() {
    if (!is_login()) { set_flash('error', 'Silakan login terlebih dahulu.'); redirect('/pages/auth/login.php'); }
}
function check_admin() {
    check_login();
    if (!is_admin()) { http_response_code(403); die('Akses ditolak.'); }
}
