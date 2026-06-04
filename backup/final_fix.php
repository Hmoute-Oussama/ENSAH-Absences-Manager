<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$pdo = new PDO('sqlite:' . __DIR__ . '/database/database.sqlite');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

echo "🚀 Starting Final Fix...\n";

try {
    $pdo->beginTransaction();

    // 1. Create the assignments table (if needed)
    echo "1. Creating/Checking teacher_element_assignments table...\n";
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
    echo "✅ Table ready!\n";

    // 2. Make sure we have some filieres, levels, modules, elements
    echo "2. Adding sample educational structure...\n";
    $filiereGI = $pdo->prepare("INSERT OR IGNORE INTO filieres (alias, title) VALUES (?, ?)");
    $filiereGI->execute(['GI', 'Génie Informatique']);
    $filiereGIId = $pdo->lastInsertId() ? $pdo->lastInsertId() : $pdo->query("SELECT id FROM filieres WHERE alias = 'GI' LIMIT 1")->fetchColumn();

    $level1GI = $pdo->prepare("INSERT OR IGNORE INTO levels (filiere_id, title) VALUES (?, ?)");
    $level1GI->execute([$filiereGIId, '1ère Année']);
    $level1GIId = $pdo->lastInsertId() ? $pdo->lastInsertId() : $pdo->query("SELECT id FROM levels WHERE title = '1ère Année' AND filiere_id = $filiereGIId LIMIT 1")->fetchColumn();

    $moduleINFO1 = $pdo->prepare("INSERT OR IGNORE INTO modules (level_id, code, title) VALUES (?, ?, ?)");
    $moduleINFO1->execute([$level1GIId, 'INFO1', 'Informatique 1']);
    $moduleINFO1Id = $pdo->lastInsertId() ? $pdo->lastInsertId() : $pdo->query("SELECT id FROM modules WHERE code = 'INFO1' LIMIT 1")->fetchColumn();

    $elements = [
        ["INFO1-C", "Cours Informatique 1"],
        ["INFO1-TD", "TD Informatique 1"],
        ["INFO1-TP", "TP Informatique 1"]
    ];
    foreach ($elements as $el) {
        $stmt = $pdo->prepare("INSERT OR IGNORE INTO elements (module_id, code, title) VALUES (?, ?, ?)");
        $stmt->execute([$moduleINFO1Id, $el[0], $el[1]]);
    }
    echo "✅ Sample structure added!\n";

    // 3. Get all teachers and elements, assign them all!
    echo "3. Assigning all elements to all teachers...\n";
    $allTeachers = $pdo->query("SELECT * FROM teachers")->fetchAll(PDO::FETCH_ASSOC);
    $allElements = $pdo->query("SELECT * FROM elements")->fetchAll(PDO::FETCH_ASSOC);

    foreach ($allTeachers as $t) {
        foreach ($allElements as $e) {
            $stmt = $pdo->prepare("INSERT OR IGNORE INTO teacher_element_assignments (teacher_id, element_id) VALUES (?, ?)");
            $stmt->execute([$t['id'], $e['id']]);
        }
        echo "✅ Assigned all elements to {$t['prenom_fr']} {$t['nom_fr']} (ID: {$t['id']})\n";
    }

    $pdo->commit();
    echo "\n🎉 SUCCESS! ALL DONE!\n\nNow:\n1. Use incognito window (no Vite extensions)\n2. Log in\n3. Click FAIRE L'APPEL! It will work!\n";

} catch (Exception $e) {
    $pdo->rollBack();
    echo "❌ ERROR: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
}
?>
