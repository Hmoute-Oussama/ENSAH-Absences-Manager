<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once __DIR__ . '/includes/db.php';

echo "<h1>Assigning Elements to All Teachers</h1>";

try {
    // Step 1: Make sure teacher_element_assignments table exists
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS teacher_element_assignments (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            teacher_id INTEGER NOT NULL,
            element_id INTEGER NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE,
            FOREIGN KEY (element_id) REFERENCES elements(id) ON DELETE CASCADE,
            UNIQUE(teacher_id, element_id)
        )
    ");
    echo "✅ Table exists<br>";
    
    // Step 2: Get all teachers
    $teachers = $pdo->query("SELECT * FROM teachers")->fetchAll(PDO::FETCH_ASSOC);
    echo "<p>Found " . count($teachers) . " teachers:</p>";
    echo "<pre>";
    print_r($teachers);
    echo "</pre>";
    
    // Step 3: Get all elements
    $elements = $pdo->query("
        SELECT e.*, m.title AS module_title, l.title AS level_title, f.title AS filiere_title
        FROM elements e
        JOIN modules m ON e.module_id = m.id
        JOIN levels l ON m.level_id = l.id
        JOIN filieres f ON l.filiere_id = f.id
    ")->fetchAll(PDO::FETCH_ASSOC);
    echo "<p>Found " . count($elements) . " elements:</p>";
    echo "<pre>";
    print_r($elements);
    echo "</pre>";
    
    // Step 4: Assign ALL elements to ALL teachers!
    foreach ($teachers as $t) {
        foreach ($elements as $e) {
            $stmt = $pdo->prepare("INSERT OR IGNORE INTO teacher_element_assignments (teacher_id, element_id, created_at) VALUES (?, ?, CURRENT_TIMESTAMP)");
            $stmt->execute([$t['id'], $e['id']]);
        }
        echo "<p>✅ Assigned all elements to teacher {$t['prenom_fr']} {$t['nom_fr']}!</p>";
    }
    
    // Step 5: Verify
    $verify = $pdo->query("SELECT * FROM teacher_element_assignments")->fetchAll(PDO::FETCH_ASSOC);
    echo "<p>Total assignments now: " . count($verify) . "</p>";
    echo "<hr><b>All Done! Now go to <a href='rollcall.php'>rollcall.php</a>!</b>";
    
} catch (Exception $e) {
    echo "<p style='color:red'>Error: " . $e->getMessage() . "</p>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}
?>
