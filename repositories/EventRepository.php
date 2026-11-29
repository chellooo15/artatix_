<?php
/**
 * Event data access. Event information is always read from `events` and
 * related venue/ticket data from their respective tables.
 */
function get_events($pdo, $search = '', $status = '', $venue_id = 0) {
    $sql = "SELECT e.*, 
                   v.name AS venue_name,
                   v.city AS venue_city,
                   v.address AS venue_address,
                   v.capacity AS venue_capacity
            FROM events e
            LEFT JOIN venues v ON v.id = e.venue_id
            WHERE e.status IN ('po_open', 'public')
              AND (e.name LIKE ? OR COALESCE(e.description, '') LIKE ? OR COALESCE(v.name, '') LIKE ?)";
    $term = '%' . trim((string)$search) . '%';
    $params = [$term, $term, $term];

    if (in_array($status, ['po_open', 'public'], true)) {
        $sql .= " AND e.status = ?";
        $params[] = $status;
    }

    if ((int)$venue_id > 0) {
        $sql .= " AND e.venue_id = ?";
        $params[] = (int)$venue_id;
    }

    $sql .= " ORDER BY e.event_date ASC, e.event_time ASC, e.id DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function get_upcoming_events($pdo, $limit = 6) {
    $limit = max(1, min(24, (int)$limit));
    $sql = "SELECT e.*, v.name AS venue_name, v.city AS venue_city
            FROM events e
            LEFT JOIN venues v ON v.id = e.venue_id
            WHERE e.status IN ('po_open', 'public')
              AND (e.event_date >= CURDATE())
            ORDER BY e.event_date ASC, e.event_time ASC, e.id DESC
            LIMIT {$limit}";
    return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

function get_event($pdo, $id) {
    $stmt = $pdo->prepare("SELECT e.*,
                                  v.name AS venue_name,
                                  v.city AS venue_city,
                                  v.address AS venue_address,
                                  v.capacity AS venue_capacity
                           FROM events e
                           LEFT JOIN venues v ON v.id = e.venue_id
                           WHERE e.id = ? LIMIT 1");
    $stmt->execute([(int)$id]);
    $event = $stmt->fetch(PDO::FETCH_ASSOC);
    return $event ?: null;
}

function get_ticket_classes($pdo, $event_id) {
    $stmt = $pdo->prepare("SELECT tc.*,
                                  GREATEST(tc.capacity - tc.sold_count, 0) AS remaining
                           FROM ticket_classes tc
                           WHERE tc.event_id = ? AND tc.is_active = 1
                           ORDER BY tc.price ASC, tc.id ASC");
    $stmt->execute([(int)$event_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
