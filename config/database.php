<?php
$host = '103.119.237.131';
$dbname = 'cpdicx55109_artatix';
$username = 'cpdicx55109_artatix';
$password = 'chello@1290';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    die('Koneksi database gagal. Periksa config/database.php dan pastikan database artatix sudah diimpor.');
}
