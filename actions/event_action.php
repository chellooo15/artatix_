<?php
require_once __DIR__ . '/../config/bootstrap.php';

$search = trim($_GET['search'] ?? '');
$events = get_events($pdo, $search);
require __DIR__ . '/../pages/events/list.php';
