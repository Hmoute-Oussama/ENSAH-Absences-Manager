<?php
require_once __DIR__ . '/includes/db.php';

try {
    // Create teacher_element_assignments table if not exists
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS teacher_element_assignments (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            teacher_id INTEGER NOT NULL,
            element_id INTEGER NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE,
            FOREIGN KEY (element_id) REFERENCES elements(id) ON DELETE CASCADE,
            UNIQUE(teacher_id, element_id)
    ");
    echo "✅ teacher_element_assignments table created<br>";
    
    // Get teacher Nadir Anouar's id
    $stmt = $pdo->query("SELECT id, nom_fr, prenom_fr FROM teachers WHERE nom_fr = 'Anouar' LIMIT 1");
    $teacher = $stmt->fetch();
    if ($teacher) {
        echo "✅ Found teacher: " . htmlspecialchars($teacher['prenom_fr']) . " " . htmlspecialchars($teacher['nom_fr']) . "<br>";
        
        // Get all available elements
        $elementStmt = $pdo->query("SELECT e.id, e.code, e.title, m.title AS module_title, l.title AS level_title, f.title AS filiere_title
                                      FROM elements e
                                      JOIN modules m ON e.module_id = m.id
                                      JOIN levels l ON m.level_id = l.id
                                      JOIN filieres f ON l.filiere_id = f.id");
        $elements = $elementStmt->fetchAll();
        echo "📚 Found " . count($elements) . " elements<br>";
        
        if (count($elements) > 0) {
            // Assign first 2 elements to our teacher
            $assignStmt = $pdo->prepare("INSERT OR IGNORE INTO teacher_element_assignments (teacher_id, element_id) VALUES (?, ?)");
            $assigned = [];
            
            foreach (array_slice($elements, 0, 2) as $element) {
                $assignStmt->execute([$teacher['id'], $element['id']]);
                $assigned[] = $element;
                echo "✅ Assigned " . htmlspecialchars($element['code']) . " - " . htmlspecialchars($element['title']) . "<br>";
            }
            echo "📊 Total assignments complete!";
        }
    } else {
        echo "❌ Teacher Nadir Anouar not found, skipping...";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . htmlspecialchars($e->getMessage()) . "<br>";
    echo $e->getTraceAsString();
}
?>
