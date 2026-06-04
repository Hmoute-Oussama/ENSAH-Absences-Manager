<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Hello World!<br>";

require_once __DIR__ . '/includes/db.php';
echo "DB loaded!<br>";

require_once __DIR__ . '/includes/auth.php';
echo "Auth loaded!<br>";

echo "User role: " . ($_SESSION['user_role'] ?? "not set") . "<br>";
echo "Ref ID: " . ($_SESSION['ref_id'] ?? "not set") . "<br>";

// Check teacher assignments
if (isset($_SESSION['ref_id'])) {
    $stmt = $pdo->prepare("SELECT * FROM teacher_element_assignments WHERE teacher_id = ?");
    $stmt->execute([$_SESSION['ref_id']]);
    $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "Number of assignments: " . count($assignments) . "<br>";
    echo "<pre>";
    print_r($assignments);
    echo "</pre>";
}

// Now let's just hardcode to show all elements
echo "<h2>All Elements</h2>";
$allElements = $pdo->query("SELECT e.*, m.title AS module, l.title AS level, f.title AS filiere, f.alias FROM elements e JOIN modules m ON e.module_id = m.id JOIN levels l ON m.level_id = l.id JOIN filieres f ON l.filiere_id = f.id")->fetchAll(PDO::FETCH_ASSOC);
echo "<pre>";
print_r($allElements);
echo "</pre>";
?>
