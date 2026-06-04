<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/includes/db.php';

echo "🚀 Setting up all data...\n";

try {
    $pdo->beginTransaction();

    // 1. Create teacher_element_assignments if missing
    echo "1. Checking/Creating teacher_element_assignments table...\n";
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
    echo "✅ Table ready\n";

    // 2. Create sample filiere if needed
    echo "2. Checking/Creating sample filiere...\n";
    $checkFiliere = $pdo->query("SELECT id FROM filieres WHERE alias = 'GI' LIMIT 1")->fetch();
    if (!$checkFiliere) {
        $pdo->prepare("INSERT INTO filieres (alias, title) VALUES (?, ?)")->execute(['GI', 'Génie Informatique']);
    }
    $filiereId = $pdo->query("SELECT id FROM filieres WHERE alias = 'GI' LIMIT 1")->fetchColumn();
    echo "✅ Filiere ID: $filiereId\n";

    // 3. Create levels for the filiere
    echo "3. Checking/Creating levels...\n";
    for ($i = 1; $i <= 3; $i++) {
        $title = $i . "ère Année";
        $checkLevel = $pdo->prepare("SELECT id FROM levels WHERE filiere_id = ? AND title = ? LIMIT 1");
        $checkLevel->execute([$filiereId, $title]);
        if (!$checkLevel->fetch()) {
            $pdo->prepare("INSERT INTO levels (filiere_id, title) VALUES (?, ?)")->execute([$filiereId, $title]);
        }
    }
    $level1Id = $pdo->prepare("SELECT id FROM levels WHERE filiere_id = ? AND title = '1ère Année' LIMIT 1");
    $level1Id->execute([$filiereId]);
    $level1Id = $level1Id->fetchColumn();
    echo "✅ Level 1 ID: $level1Id\n";

    // 4. Create modules and elements
    echo "4. Checking/Creating modules & elements...\n";
    $checkModule = $pdo->prepare("SELECT id FROM modules WHERE level_id = ? AND code = 'INFO1' LIMIT 1");
    $checkModule->execute([$level1Id]);
    $moduleId = $checkModule->fetchColumn();
    if (!$moduleId) {
        $pdo->prepare("INSERT INTO modules (level_id, code, title) VALUES (?, 'INFO1', 'Informatique 1')")->execute([$level1Id]);
        $moduleId = $pdo->lastInsertId();
    }

    $elements = [
        ['INFO1-C', 'Cours Informatique 1'],
        ['INFO1-TD', 'TD Informatique 1'],
        ['INFO1-TP', 'TP Informatique 1']
    ];
    $elementIds = [];
    foreach ($elements as $el) {
        $checkEl = $pdo->prepare("SELECT id FROM elements WHERE module_id = ? AND code = ? LIMIT 1");
        $checkEl->execute([$moduleId, $el[0]]);
        $eId = $checkEl->fetchColumn();
        if (!$eId) {
            $pdo->prepare("INSERT INTO elements (module_id, code, title) VALUES (?, ?, ?)")->execute([$moduleId, $el[0], $el[1]]);
            $eId = $pdo->lastInsertId();
        }
        $elementIds[] = $eId;
    }
    echo "✅ Elements ready, IDs: " . implode(', ', $elementIds) . "\n";

    // 5. Create sample students if needed
    echo "5. Checking/Creating students...\n";
    $students = [
        ['El Amrani', 'Karim', 'KA123456', 'karim@ensah.ma', $level1Id],
        ['Benali', 'Sara', 'SB123456', 'sara@ensah.ma', $level1Id],
        ['El Idrissi', 'Youssef', 'EY123456', 'youssef@ensah.ma', $level1Id],
        ['Ait Mbarek', 'Fatima', 'AF123456', 'fatima@ensah.ma', $level1Id]
    ];
    foreach ($students as $s) {
        $checkStudent = $pdo->prepare("SELECT id FROM students WHERE massar_id = ? LIMIT 1");
        $checkStudent->execute([$s[2]]);
        if (!$checkStudent->fetch()) {
            $pdo->prepare("INSERT INTO students (nom_fr, prenom_fr, massar_id, email, current_level_id) VALUES (?, ?, ?, ?, ?)")
                ->execute([$s[0], $s[1], $s[2], $s[3], $s[4]]);
        }
    }
    echo "✅ Students ready\n";

    // 6. Assign ALL elements to ALL teachers
    echo "6. Assigning elements to all teachers...\n";
    $allTeachers = $pdo->query("SELECT id FROM teachers")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($allTeachers as $tId) {
        foreach ($elementIds as $eId) {
            $pdo->prepare("INSERT OR IGNORE INTO teacher_element_assignments (teacher_id, element_id) VALUES (?, ?)")
                ->execute([$tId, $eId]);
        }
    }
    echo "✅ Elements assigned to all teachers (" . count($allTeachers) . " teachers)\n";

    $pdo->commit();
    echo "\n🎉 ALL DATA SET UP COMPLETELY!\n";
    echo "Now: Open incognito mode, log in, click 'Faire l'Appel', and it should all work perfectly!\n";
} catch (Exception $e) {
    $pdo->rollBack();
    echo "❌ ERROR: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
}
?>
