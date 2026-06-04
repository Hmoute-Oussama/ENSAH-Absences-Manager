<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/utils.php';

require_role(['teacher']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        http_response_code(400);
        exit;
    }

    $typeSeance = $_POST['type_seance'] ?? '';
    $absentIds = $_POST['absent_ids'] ?? [];
    $elementId = isset($_GET['element_id']) ? (int)$_GET['element_id'] : 0;
    $teacherId = $_SESSION['ref_id'];
    $academicYear = getAcademicYear();

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("
            INSERT INTO absences (date_time, element_id, type_seance, state, student_id, teacher_id, academic_year)
            VALUES (CURRENT_TIMESTAMP, ?, ?, 'non justifiée', ?, ?, ?)
        ");
        foreach ($absentIds as $studentId) {
            $stmt->execute([$elementId, $typeSeance, $studentId, $teacherId, $academicYear]);
        }
        $pdo->commit();
        http_response_code(200);
    } catch (Exception $e) {
        $pdo->rollBack();
        http_response_code(500);
        echo "Erreur: " . $e->getMessage();
    }
}
?>
