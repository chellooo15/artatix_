<?php
function get_user_orders($pdo, $user_id) {
    $sql = "SELECT o.*, e.name AS event_name, e.event_date, e.event_time,
                   v.name AS venue_name, v.city AS venue_city,
                   COALESCE(SUM(oi.quantity), 0) AS item_quantity
            FROM orders o
            LEFT JOIN events e ON e.id=o.event_id
            LEFT JOIN venues v ON v.id=e.venue_id
            LEFT JOIN order_items oi ON oi.order_id=o.id
            WHERE o.user_id=?
            GROUP BY o.id
            ORDER BY o.created_at DESC";
    $s=$pdo->prepare($sql); $s->execute([$user_id]); return $s->fetchAll();
}
function get_order($pdo, $id, $user_id = null) {
    $sql="SELECT o.*, e.name AS event_name, e.event_date, e.event_time, e.description AS event_description,
                 e.status AS event_status, e.banner_image, v.name AS venue_name, v.city AS venue_city,
                 NULL AS venue_address, NULL AS venue_capacity
          FROM orders o
          LEFT JOIN events e ON e.id=o.event_id
          LEFT JOIN venues v ON v.id=e.venue_id
          WHERE o.id=?";
    $args=[$id]; if ($user_id !== null) { $sql .= " AND o.user_id=?"; $args[]=$user_id; }
    $s=$pdo->prepare($sql); $s->execute($args); return $s->fetch();
}
function get_order_items($pdo, $order_id) {
    $s=$pdo->prepare("SELECT oi.*, tc.name AS ticket_name, tc.class_type AS ticket_type, tc.benefits
                      FROM order_items oi
                      LEFT JOIN ticket_classes tc ON tc.id=oi.ticket_class_id
                      WHERE oi.order_id=? ORDER BY oi.id ASC");
    $s->execute([$order_id]); return $s->fetchAll();
}
