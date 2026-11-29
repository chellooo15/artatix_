<?php
function validate_required($data, $fields) {
    $errors = [];
    foreach ($fields as $field => $label) {
        if (!isset($data[$field]) || trim((string)$data[$field]) === '') $errors[] = $label . ' wajib diisi.';
    }
    return $errors;
}
function validate_email($email) { return filter_var($email, FILTER_VALIDATE_EMAIL) ? [] : ['Format email tidak valid.']; }
function validate_min_length($value, $length, $label) { return strlen($value) >= $length ? [] : [$label . ' minimal ' . $length . ' karakter.']; }
