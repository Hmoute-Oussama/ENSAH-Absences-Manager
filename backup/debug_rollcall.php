<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

echo "<h1>Debug: Faire l'Appel</h1>";

// Check if logged in
if (!isset($_SESSION['user_id'])) {
    echo "<p style='color:red'>Not logged in! First <a href='login.php'>login here</a>.</p>";
    exit();
}

// Get user info
echo "<h2>1. User Info</h2>";
echo "<pre>";
print_r([
    'user_id' => $_SESSION['user_id'],
    'user_role' => $_SESSION['user_role'],
    'ref_id' => $_SESSION['ref_id'],
    'user_name' => $_SESSION['user_name'],
]);
echo "</pre>";

// Check teachers table
echo "<h2>2. Teachers in DB</h2>";
$stmtTeachers = $pdo->query("SELECT * FROM teachers");
$teachers = $stmtTeachers->fetchAll(PDO::FETCH_ASSOC);
echo "<pre>";
print_r($teachers);
echo "</pre>";

// Check teacher_element_assignments
echo "<h2>3. Teacher Assignments</h2>";
$stmtAssignments = $pdo->query("
    SELECT tea.*, 
           t.prenom_fr, t.nom_fr, 
           e.code AS element_code, e.title AS element_title,
           m.title AS module_title, l.title AS level_title, f.title AS filiere_title
    FROM teacher_element_assignments tea
    LEFT JOIN teachers t ON tea.teacher_id = t.id
    LEFT JOIN elements e ON tea.element_id = e.id
    LEFT JOIN modules m ON e.module_id = m.id
    LEFT JOIN levels l ON m.level_id = l.id
    LEFT JOIN filieres f ON l.filiere_id = f.id
");
$assignments = $stmtAssignments->fetchAll(PDO::FETCH_ASSOC);
echo "<pre>";
print_r($assignments);
echo "</pre>";

// Check elements/modules/levels/filieres
echo "<h2>4. All Filieres</h2>";
$fils = $pdo->query("SELECT * FROM filieres")->fetchAll(PDO::FETCH_ASSOC);
echo "<pre>";
print_r($fils);
echo "</pre>";

echo "<h2>5. All Levels</h2>";
$levs = $pdo->query("SELECT * FROM levels")->fetchAll(PDO::FETCH_ASSOC);
echo "<pre>";
print_r($levs);
echo "</pre>";

echo "<h2>6. All Modules</h2>";
$mods = $pdo->query("SELECT * FROM modules")->fetchAll(PDO::FETCH_ASSOC);
echo "<pre>";
print_r($mods);
echo "</pre>";

echo "<h2>7. All Elements</h2>";
$els = $pdo->query("SELECT * FROM elements")->fetchAll(PDO::FETCH_ASSOC);
echo "<pre>";
print_r($els);
echo "</pre>";

// Try to create assignments if none
echo "<h2>8. Let's fix it!</h2>";
try {
    // Step 1: Check if Nadir Anouar exists
    $stmt = $pdo->prepare("SELECT id FROM teachers WHERE nom_fr = 'Anouar' AND prenom_fr = 'Nadir' LIMIT 1");
    $stmt->execute();
    $teacher = $stmt->fetch();
    
    if ($teacher) {
        $teacherId = $teacher['id'];
        echo "<p>✅ Found teacher Nadir Anouar (ID: $teacherId)</p>";
        
        // Step 2: Get all elements
        $elements = $pdo->query("SELECT * FROM elements LIMIT 2")->fetchAll(PDO::FETCH_ASSOC);
        
        if (count($elements) > 0) {
            foreach ($elements as $el) {
                $insertStmt = $pdo->prepare("INSERT OR IGNORE INTO teacher_element_assignments (teacher_id, element_id, created_at) VALUES (?, ?, CURRENT_TIMESTAMP)");
                $insertStmt->execute([$teacherId, $el['id']]);
                echo "<p>✅ Assigned element {$el['code']} (ID {$el['id']}) to teacher!</p>";
            }
        } else {
            echo "<p>⚠️ No elements found! Let's create a sample filiere/level/module/element!</p>";
            
            // Create sample data
            $pdo->beginTransaction();
            
            $pdo->exec("INSERT OR IGNORE INTO filieres (alias, title) VALUES ('GI', 'Génie Informatique')");
            $filiereId = $pdo->lastInsertId();
            
            $pdo->exec("INSERT OR IGNORE INTO levels (filiere_id, title) VALUES ($filiereId, '1ère Année')");
            $levelId = $pdo->lastInsertId();
            
            $pdo->exec("INSERT OR IGNORE INTO modules (level_id, code, title) VALUES ($levelId, 'INFO1', 'Informatique 1')");
            $moduleId = $pdo->lastInsertId();
            
            $pdo->exec("INSERT OR IGNORE INTO elements (module_id, code, title) VALUES ($moduleId, 'INFO1-TD', 'TD Informatique 1')");
            $elementId = $pdo->lastInsertId();
            
            // Assign
            $pdo->prepare("INSERT OR IGNORE INTO teacher_element_assignments (teacher_id, element_id, created_at) VALUES (?, ?, CURRENT_TIMESTAMP)")
               ->execute([$teacherId, $elementId]);
            
            $pdo->commit();
            echo "<p>✅ Created sample data and assigned to teacher!</p>";
        }
    } else {
        echo "<p>❌ No teacher Nadir Anouar found, let's create one!</p>";
        // Create sample teacher
        $pdo->prepare("INSERT OR IGNORE INTO teachers (nom_fr, prenom_fr, nom_ar, prenom_ar, cin, email) 
                       VALUES ('Anouar', 'Nadir', 'أنور', 'نادر', 'AN123456', 'nadir.anouar@ensah.ma')")
           ->execute();
        $teacherId = $pdo->lastInsertId();
        echo "<p>✅ Created teacher Nadir Anouar (ID: $teacherId)</p>";
        
        // Now create sample filiere/level/module/element
        $pdo->beginTransaction();
        
        $pdo->exec("INSERT OR IGNORE INTO filieres (alias, title) VALUES ('GI', 'Génie Informatique')");
        $filiereId = $pdo->lastInsertId();
        
        $pdo->exec("INSERT OR IGNORE INTO levels (filiere_id, title) VALUES ($filiereId, '1ère Année')");
        $levelId = $pdo->lastInsertId();
        
        $pdo->exec("INSERT OR IGNORE INTO modules (level_id, code, title) VALUES ($levelId, 'INFO1', 'Informatique 1')");
        $moduleId = $pdo->lastInsertId();
        
        $pdo->exec("INSERT OR IGNORE INTO elements (module_id, code, title) VALUES ($moduleId, 'INFO1-TD', 'TD Informatique 1')");
        $elementId = $pdo->lastInsertId();
        
        // Assign
        $pdo->prepare("INSERT OR IGNORE INTO teacher_element_assignments (teacher_id, element_id, created_at) VALUES (?, ?, CURRENT_TIMESTAMP)")
           ->execute([$teacherId, $elementId]);
        
        $pdo->commit();
        echo "<p>✅ Created sample data and assigned to teacher!</p>";
    }
    
    echo "<p><b>Great! Now go to <a href='rollcall.php'>rollcall.php</a>!</b></p>";
    
} catch (Exception $e) {
    echo "<p style='color:red'>Error: " . $e->getMessage() . "</p>";
    echo "<p style='color:red'>Stack trace: " . $e->getTraceAsString() . "</p>";
}
?>
