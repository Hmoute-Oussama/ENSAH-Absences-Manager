<?php
require_once 'includes/db.php';
$stmt = $pdo->query("SELECT name, sql FROM sqlite_master WHERE type='table';");
while ($row = $stmt->fetch()) {
    echo $row['name'] . ":\n" . $row['sql'] . "\n\n";
}
