<?php
function get_venues($pdo) { return $pdo->query("SELECT * FROM venues ORDER BY name ASC")->fetchAll(); }
