<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/includes/db.php';

echo "Fixing Roll Call Data...\n";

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
    echo "✅ Filieres ready!\n";
    
    // Step 2: Get GI's ID and make 3 levels
    $stmt = $pdo->query("SELECT id FROM filieres WHERE alias = 'GI' LIMIT 1");
    $filiereGI = $stmt->fetch(PDO::FETCH_ASSOC);
    $giId = $filiereGI['id'];
    
    for ($i = 1; $i <= 3; $i++) {
        $levelTitle = $i . "ère Année";
        $stmt = $pdo->prepare("INSERT OR IGNORE INTO levels (filiere_id, title) VALUES (?, ?)");
        $stmt->execute([$giId, $levelTitle]);
    }
    
    // Step 3: Get GI's 1st level
    $stmt = $pdo->query("SELECT id FROM levels WHERE filiere_id = $giId ORDER BY id LIMIT 1");
    $giLevel1 = $stmt->fetch(PDO::FETCH_ASSOC);
    $giLevel1Id = $giLevel1['id'];
    echo "✅ GI Levels ready! (Level 1 ID: $giLevel1Id)\n";
    
    // Step 4: Make sure we have teacher Nadir Anouar
    $stmt = $pdo->prepare("INSERT OR IGNORE INTO teachers (nom_fr, prenom_fr, email, cin) VALUES ('Anouar', 'Nadir', 'nadir.anouar@ensah.ma', 'AN123456')");
    $stmt->execute();
    $teacherId = $pdo->lastInsertId();
    if (!$teacherId) {
        $stmt = $pdo->query("SELECT id FROM teachers WHERE nom_fr = 'Anouar' AND prenom_fr = 'Nadir' LIMIT 1");
        $t = $stmt->fetch(PDO::FETCH_ASSOC);
        $teacherId = $t['id'];
    }
    echo "✅ Teacher Nadir Anouar ready! (ID: $teacherId)\n";
    
    // Step 5: Make sample module and elements
    $stmt = $pdo->prepare("INSERT OR IGNORE INTO modules (level_id, code, title) VALUES (?, 'INFO1', 'Informatique 1')");
    $stmt->execute([$giLevel1Id]);
    $moduleId = $pdo->lastInsertId();
    if (!$moduleId) {
        $stmt = $pdo->query("SELECT id FROM modules WHERE code = 'INFO1' LIMIT 1");
        $m = $stmt->fetch(PDO::FETCH_ASSOC);
        $moduleId = $m['id'];
    }
    echo "✅ Module INFO1 ready! (ID: $moduleId)\n";
    
    $elements = [['INFO1-C', 'Cours Informatique 1'], ['INFO1-TD', 'TD Informatique 1'], ['INFO1-TP', 'TP Informatique 1']];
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
    echo "✅ Elements ready! IDs: " . implode(', ', $elementIds) . "\n";
    
    // Step 6: Assign teacher to these elements
    foreach ($elementIds as $eid) {
        $stmt = $pdo->prepare("INSERT OR IGNORE INTO teacher_element_assignments (teacher_id, element_id, created_at) VALUES (?, ?, CURRENT_TIMESTAMP)");
        $stmt->execute([$teacherId, $eid]);
    }
    echo "✅ Teacher assigned to elements!\n";
    
    // Step 7: Make user nadiranouar
    $passwordHash = password_hash('Teacher@123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT OR IGNORE INTO users (login, password_hash, role, ref_id, full_name) 
                           VALUES ('nadiranouar', ?, 'teacher', ?, 'Nadir Anouar')");
    $stmt->execute([$passwordHash, $teacherId]);
    echo "✅ User nadiranouar ready! Password: Teacher@123\n";
    
    // Step 8: Make sample students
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
    echo "✅ Sample students ready! (" . count($students) . ")\n";
    
    $pdo->commit();
    
    echo "\n🎉 All Set! Now:\n";
    echo "1. Open browser (incognito/no Vite extension) to http://localhost:8000\n";
    echo "2. Log in with: nadiranouar / Teacher@123\n";
    echo "3. Click 'Faire l'Appel' in the sidebar!\n";
    
} catch (Exception $e) {
    $pdo->rollBack();
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
}
?>
