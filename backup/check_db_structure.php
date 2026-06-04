<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/includes/db.php';

echo "<h1>Database Structure</h1>";
try {
    $stmt = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    foreach ($tables as $table) {
        echo "<h2 style='color:#3b82f6'>$table</h2>";
        
        $columnsStmt = $pdo->query("PRAGMA table_info('$table')");
        $columns = $columnsStmt->fetchAll(PDO::FETCH_ASSOC);
        echo "<table style='border-collapse: collapse; border: 1px solid #ccc; margin-bottom: 20px;'>";
        echo "<tr><th style='padding: 8px; border:1px solid #ccc; background: #f5f5f5;'>Column</th><th style='padding:8px; border:1px solid #ccc; background:#f5f5f5'>Type</th><th style='padding:8px; border:1px solid #ccc; background:#f5f5f5'>Not Null</th><th style='padding:8px; border:1px solid #ccc; background:#f5f5f5'>Default</th><th style='padding:8px; border:1px solid #ccc; background:#f5f5f5'>PK</th></tr>";
        foreach ($columns as $col) {
            echo "<tr>
                <td style='padding: 8px; border:1px solid #ccc;'>" . htmlspecialchars($col['name']) . "</td>
                <td style='padding:8px; border:1px solid #ccc;'>" . htmlspecialchars($col['type']) . "</td>
                <td style='padding:8px; border:1px solid #ccc;'>" . ($col['notnull'] ? 'Yes' : 'No') . "</td>
                <td style='padding:8px; border:1px solid #ccc;'>" . htmlspecialchars($col['dflt_value']) . "</td>
                <td style='padding:8px; border:1px solid #ccc;'>" . ($col['pk'] ? 'Yes' : 'No') . "</td>
            </tr>";
        }
        echo "</table>";
        
        $countStmt = $pdo->query("SELECT COUNT(*) FROM $table");
        $count = $countStmt->fetchColumn();
        echo "<p>Row count: $count</p>";
        
        echo "<h4>Sample data:</h4>";
        $sampleStmt = $pdo->query("SELECT * FROM $table LIMIT 3");
        $sampleData = $sampleStmt->fetchAll(PDO::FETCH_ASSOC);
        if (count($sampleData) >0) {
            echo "<pre>";
            var_dump($sampleData);
            echo "</pre>";
        } else {
            echo "No data in this table.<br>";
        }
    }
} catch (Exception $e) {
    echo "❌ Error: " . htmlspecialchars($e->getMessage()) . "<br>";
    echo "Stack trace: " . htmlspecialchars($e->getTraceAsString()) . "<br>";
}
?>
