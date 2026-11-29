<?php
function get_order_tickets($pdo, $order_id) { $s=$pdo->prepare("SELECT * FROM tickets WHERE order_id=? ORDER BY id ASC"); $s->execute([$order_id]); return $s->fetchAll(); }
