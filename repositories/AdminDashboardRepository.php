<?php
function get_admin_dashboard_stats($pdo) {
    $stats = [];

    $stats['total_events'] = (int)$pdo->query("SELECT COUNT(*) FROM events")->fetchColumn();
    $stats['active_events'] = (int)$pdo->query("SELECT COUNT(*) FROM events WHERE status IN ('po_open', 'public')")->fetchColumn();
    $stats['total_orders'] = (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();

    $stmt = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE LOWER(status) IN ('paid', 'success', 'completed', 'lunas')");
    $stats['total_revenue'] = (float)$stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM orders WHERE LOWER(status) IN ('pending', 'unpaid', 'waiting_payment', 'waiting')");
    $stats['pending_orders'] = (int)$stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM orders WHERE LOWER(status) IN ('waiting_confirmation', 'waiting_verification', 'review')");
    $stats['verification_orders'] = (int)$stmt->fetchColumn();

    return $stats;
}

function get_admin_recent_orders($pdo) {
    $sql = "SELECT o.id, o.total_amount, o.status, o.created_at,
                   e.name AS event_name, u.name AS buyer_name
            FROM orders o
            LEFT JOIN events e ON e.id = o.event_id
            LEFT JOIN users u ON u.id = o.user_id
            ORDER BY o.created_at DESC, o.id DESC
            LIMIT 5";
    return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

function get_admin_events($pdo) {
    $sql = "SELECT e.id, e.name, e.event_date, e.status, e.po_quota,
                   v.name AS venue_name
            FROM events e
            LEFT JOIN venues v ON v.id = e.venue_id
            ORDER BY e.event_date ASC, e.id DESC
            LIMIT 5";
    return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

function get_admin_flash_codes($pdo) {
    $columns = $pdo->query("SHOW COLUMNS FROM po_accesses")->fetchAll(PDO::FETCH_ASSOC);
    $names = [];
    foreach ($columns as $column) {
        $names[] = $column['Field'];
    }

    $codeColumn = '';
    foreach (['code', 'po_code', 'access_code', 'flash_code'] as $name) {
        if (in_array($name, $names, true)) {
            $codeColumn = $name;
            break;
        }
    }

    if ($codeColumn === '') {
        return [];
    }

    $selectEvent = in_array('event_id', $names, true)
        ? ', e.name AS event_name'
        : ", '' AS event_name";
    $joinEvent = in_array('event_id', $names, true)
        ? ' LEFT JOIN events e ON e.id = p.event_id'
        : '';

    $orderColumn = in_array('created_at', $names, true) ? 'p.created_at' : 'p.id';
    $sql = "SELECT p.*, p.`" . $codeColumn . "` AS flash_code" . $selectEvent . "
            FROM po_accesses p" . $joinEvent . "
            ORDER BY " . $orderColumn . " DESC
            LIMIT 5";

    return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

function get_admin_venues($pdo) {
    $sql = "SELECT v.id, v.name, v.city, v.capacity, COUNT(e.id) AS total_events
            FROM venues v
            LEFT JOIN events e ON e.venue_id = v.id
            GROUP BY v.id, v.name, v.city, v.capacity
            ORDER BY v.name ASC
            LIMIT 5";
    return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}


function get_admin_po_codes($pdo, $eventId = 0) {
    $columns = $pdo->query("SHOW COLUMNS FROM po_accesses")->fetchAll(PDO::FETCH_ASSOC);
    $names = [];
    foreach ($columns as $column) $names[] = $column['Field'];

    $codeColumn = '';
    foreach (['code', 'po_code', 'access_code', 'flash_code'] as $candidate) {
        if (in_array($candidate, $names, true)) { $codeColumn = $candidate; break; }
    }

    $quotaColumn = '';
    foreach (['quota', 'max_uses', 'max_usage', 'max_quota', 'quantity'] as $candidate) {
        if (in_array($candidate, $names, true)) { $quotaColumn = $candidate; break; }
    }

    if ($codeColumn === '' || $quotaColumn === '' || !in_array('event_id', $names, true)) {
        return [];
    }

    $usedColumn = '';
    foreach (['used_count', 'usage_count', 'used', 'used_quota'] as $candidate) {
        if (in_array($candidate, $names, true)) { $usedColumn = $candidate; break; }
    }

    $expiryColumn = '';
    foreach (['expires_at', 'valid_until'] as $candidate) {
        if (in_array($candidate, $names, true)) { $expiryColumn = $candidate; break; }
    }

    if (in_array('is_active', $names, true)) $activeSql = 'p.is_active';
    elseif (in_array('active', $names, true)) $activeSql = 'p.active';
    elseif (in_array('status', $names, true)) $activeSql = "CASE WHEN LOWER(p.status) IN ('active','aktif') THEN 1 ELSE 0 END";
    else $activeSql = '1';

    $creatorJoin = '';
    $creatorSql = "'-' AS creator_name";
    foreach (['created_by', 'user_id', 'admin_id'] as $creatorColumn) {
        if (in_array($creatorColumn, $names, true)) {
            $creatorJoin = " LEFT JOIN users u ON u.id = p.`$creatorColumn`";
            $creatorSql = "COALESCE(u.name, '-') AS creator_name";
            break;
        }
    }

    $usedSql = $usedColumn ? "p.`$usedColumn`" : '0';
    $expirySql = $expiryColumn ? "p.`$expiryColumn`" : 'NULL';

    $sql = "SELECT p.id, p.`$codeColumn` AS code, p.`$quotaColumn` AS quota,
                   $usedSql AS used_count, $expirySql AS expires_at,
                   $activeSql AS is_active, $creatorSql,
                   COALESCE(e.name, '-') AS event_name
            FROM po_accesses p
            LEFT JOIN events e ON e.id = p.event_id
            $creatorJoin
            WHERE 1 = 1";
    $params = [];

    if ($eventId > 0) {
        $sql .= " AND p.event_id = ?";
        $params[] = $eventId;
    }

    $sql .= in_array('created_at', $names, true) ? " ORDER BY p.created_at DESC" : " ORDER BY p.id DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
