<?php
session_start();
echo "<h1>Session Info</h1>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

require_once __DIR__ . '/includes/db.php';
echo "<hr><h1>DB Checks</h1>";

// Check current teacher's assignments
if (isset($_SESSION['ref_id'])) {
    $teacherId = $_SESSION['ref_id'];
    echo "<p>Teacher ID from session: $teacherId</p>";
    
    $stmt = $pdo->prepare("SELECT tea.*, e.title, m.title, l.title, f.title 
                           FROM teacher_element_assignments tea
                           JOIN elements e ON tea.element_id = e.id
                           JOIN modules m ON e.module_id = m.id
                           JOIN levels l ON m.level_id = l.id
                           JOIN filieres f ON l.filiere_id = f.id
                           WHERE teacher_id = ?");
    $stmt->execute([$teacherId]);
    $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<h2>Teacher's Assignments:</h2><pre>";
    print_r($assignments);
    echo "</pre>";
} else {
    echo "<p style='color:red'>No ref_id in session!</p>";
}
?>
