<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 0);

echo "=== STARTING TEST ===\n";

require_once __DIR__ . '/includes/db.php';
echo "✅ Included db.php\n";

require_once __DIR__ . '/includes/auth.php';
echo "✅ Included auth.php\n";

try {
    $stmt = $pdo->query("SELECT * FROM users WHERE login = 'nadiranouar'");
    $user = $stmt->fetch();
    echo "✅ User found: " . ($user['login'] ?? 'not found') . "\n";
    echo "   User role: " . ($user['role'] ?? 'unknown') . "\n";
    echo "   User ref_id: " . ($user['ref_id'] ?? 'null') . "\n";
} catch (Exception $e) {
    echo "❌ Error getting user: " . $e->getMessage() . "\n";
    echo "   Stack trace:\n" . $e->getTraceAsString() . "\n";
    exit();
}

if (!$user) {
    echo "❌ No user found!\n";
    exit();
}

try {
    $stmtT = $pdo->prepare("SELECT * FROM teachers WHERE id = ?");
    $stmtT->execute([$user['ref_id']]);
    $teacher = $stmtT->fetch();
    echo "✅ Teacher found: " . ($teacher['prenom_fr'] ?? '') . " " . ($teacher['nom_fr'] ?? '') . "\n";
} catch (Exception $e) {
    echo "❌ Error getting teacher: " . $e->getMessage() . "\n";
    echo "   Stack trace:\n" . $e->getTraceAsString() . "\n";
    exit();
}

try {
    $stmtAssignments = $pdo->prepare("SELECT DISTINCT l.id as level_id, l.title as level_title, f.id as filiere_id, f.title as filiere_title, f.alias as filiere_alias
                                       FROM teacher_element_assignments a
                                       JOIN elements e ON a.element_id = e.id
                                       JOIN modules m ON e.module_id = m.id
                                       JOIN levels l ON m.level_id = l.id
                                       JOIN filieres f ON l.filiere_id = f.id
                                       WHERE a.teacher_id = ?
                                       ORDER BY f.title, l.title");
    $stmtAssignments->execute([$user['ref_id']]);
    $assignedLevels = $stmtAssignments->fetchAll();
    echo "✅ " . count($assignedLevels) . " assigned levels found\n";
} catch (Exception $e) {
    echo "❌ Error getting assignments: " . $e->getMessage() . "\n";
    echo "   Stack trace:\n" . $e->getTraceAsString() . "\n";
    exit();
}

echo "=== ALL TESTS PASSED ===";
?>
