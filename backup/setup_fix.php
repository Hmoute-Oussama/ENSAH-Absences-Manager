<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/includes/db.php';

echo "<h1>Fixing Roll Call Data...</h1>";

try {
    $pdo->beginTransaction();
    
    // Step 1: Make sure we have filieres
    $filiereData = [
        ['GI', 'Génie Informatique'],
        ['GC', 'Génie Civil'],
        ['GEER', 'Génie Énergétique et Énergies Renouvelables'],
        ['GEE', 'Génie de l\'Eau et de l\'Environnement'],
        ['GM', 'Génie Mécanique'],
        ['ID', 'Ingénierie des Données'],
        ['TDIA', 'Transformation Digitale et Intelligence Artificielle']
    ];
    
    foreach ($filiereData as $fil) {
        $stmt = $pdo->prepare("INSERT OR IGNORE INTO filieres (alias, title) VALUES (?, ?)");
        $stmt->execute([$fil[0], $fil[1]]);
    }
    echo "<p>✅ Filieres ready!</p>";
    
    // Step 2: Make sure we have levels
    $filiereIds = [];
    $stmt = $pdo->query("SELECT id, alias FROM filieres");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $filiereIds[$row['alias']] = $row['id'];
    }
    
    foreach ($filiereIds as $alias => $fid) {
        for ($i = 1; $i <= 3; $i++) {
            $stmt = $pdo->prepare("INSERT OR IGNORE INTO levels (filiere_id, title) VALUES (?, ?)");
            $stmt->execute([$fid, "$ière Année"]);
        }
    }
    echo "<p>✅ Levels ready!</p>";
    
    // Step 3: Make sure we have teacher Nadir Anouar
    $stmt = $pdo->prepare("INSERT OR IGNORE INTO teachers (nom_fr, prenom_fr, email, cin) VALUES ('Anouar', 'Nadir', 'nadir.anouar@ensah.ma', 'AN123456')");
    $stmt->execute();
    $teacherId = $pdo->lastInsertId();
    if (!$teacherId) {
        // If already existed, get ID
        $stmt = $pdo->query("SELECT id FROM teachers WHERE nom_fr = 'Anouar' AND prenom_fr = 'Nadir' LIMIT 1");
        $t = $stmt->fetch(PDO::FETCH_ASSOC);
        $teacherId = $t['id'];
    }
    echo "<p>✅ Teacher Nadir Anouar ready! (ID: $teacherId)</p>";
    
    // Step 4: Make sample modules and elements
    $levelIds = [];
    $stmt = $pdo->query("SELECT l.id, l.title, f.alias FROM levels l JOIN filieres f ON l.filiere_id = f.id WHERE f.alias = 'GI' LIMIT 1");
    $l = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($l) {
        $giLevel1Id = $l['id'];
        
        // Create a module
        $stmt = $pdo->prepare("INSERT OR IGNORE INTO modules (level_id, code, title) VALUES (?, 'INFO1', 'Informatique 1')");
        $stmt->execute([$giLevel1Id]);
        $moduleId = $pdo->lastInsertId();
        
        if (!$moduleId) {
            $stmt = $pdo->query("SELECT id FROM modules WHERE code = 'INFO1' LIMIT 1");
            $m = $stmt->fetch(PDO::FETCH_ASSOC);
            $moduleId = $m['id'];
        }
        
        // Create elements
        $elements = [
            ['INFO1-C', 'Cours Informatique 1'],
            ['INFO1-TD', 'TD Informatique 1'],
            ['INFO1-TP', 'TP Informatique 1']
        ];
        
        $elementIds = [];
        foreach ($elements as $el) {
            $stmt = $pdo->prepare("INSERT OR IGNORE INTO elements (module_id, code, title) VALUES (?, ?, ?)");
            $stmt->execute([$moduleId, $el[0], $el[1]]);
            $eid = $pdo->lastInsertId();
            
            if (!$eid) {
                $stmt = $pdo->query("SELECT id FROM elements WHERE code = '{$el[0]}' LIMIT 1");
                $e = $stmt->fetch(PDO::FETCH_ASSOC);
                $eid = $e['id'];
            }
            $elementIds[] = $eid;
        }
        
        echo "<p>✅ Module and Elements ready!</p>";
        
        // Step 5: Assign teacher to these elements
        foreach ($elementIds as $eid) {
            $stmt = $pdo->prepare("INSERT OR IGNORE INTO teacher_element_assignments (teacher_id, element_id, created_at) VALUES (?, ?, CURRENT_TIMESTAMP)");
            $stmt->execute([$teacherId, $eid]);
        }
        echo "<p>✅ Teacher assigned to elements!</p>";
        
        // Step 6: Make a user for this teacher
        $passwordHash = password_hash('Teacher@123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT OR IGNORE INTO users (login, password_hash, role, ref_id, full_name) 
                               VALUES ('nadiranouar', ?, 'teacher', ?, 'Nadir Anouar')");
        $stmt->execute([$passwordHash, $teacherId]);
        echo "<p>✅ User nadiranouar ready!</p>";
        
        // Step 7: Make sample students
        $students = [
            ['El Amrani', 'Karim', 'KA123456', 'karim.elamrani@ensah.ma'],
            ['Benali', 'Sara', 'SB123456', 'sara.benali@ensah.ma'],
            ['El Idrissi', 'Youssef', 'EY123456', 'youssef.elidrissi@ensah.ma'],
            ['Ait Mbarek', 'Fatima', 'AF123456', 'fatima.aitmbarek@ensah.ma']
        ];
        
        foreach ($students as $s) {
            $stmt = $pdo->prepare("INSERT OR IGNORE INTO students (nom_fr, prenom_fr, massar_id, email, current_level_id) 
                                   VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$s[0], $s[1], $s[2], $s[3], $giLevel1Id]);
        }
        echo "<p>✅ Sample students ready!</p>";
    }
    
    $pdo->commit();
    
    echo "<hr>";
    echo "<h2>✅ All Set! Now go to:</h2>";
    echo "<ol>";
    echo "<li><a href='login.php'>login.php</a> - log in with <b>nadiranouar</b> / <b>Teacher@123</b></li>";
    echo "<li><a href='rollcall.php'>rollcall.php</a> - test the roll call!</li>";
    echo "</ol>";
    
} catch (Exception $e) {
    $pdo->rollBack();
    echo "<p style='color:red'>Error: " . $e->getMessage() . "</p>";
    echo "<pre style='background:#fee; padding:10px'>" . $e->getTraceAsString() . "</pre>";
}
?>
