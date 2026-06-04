<?php
function log_page_action($page, $action) {
    global $pdo;
    $userId = $_SESSION['user_id'] ?? null;
    try {
        $stmt = $pdo->prepare("INSERT INTO logs (user_id, page, action, date_time) VALUES (?, ?, ?, ?)");
        $stmt->execute([$userId, $page, $action, date('Y-m-d H:i:s')]);
    } catch (Exception $e) {}
}

function get_student_warning_elements($studentId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT e.title as element_name, e.code as element_code, COUNT(a.id) as count_absences 
                           FROM absences a 
                           JOIN elements e ON a.element_id = e.id 
                           WHERE a.student_id = ? AND a.state = 'non justifiée' 
                           GROUP BY e.id 
                           HAVING count_absences >= 3");
    $stmt->execute([$studentId]);
    return $stmt->fetchAll();
}

function name_phonetic_match($search, $nom, $prenom) {
    $search = strtolower(trim($search));
    $fullName = strtolower($prenom . ' ' . $nom);
    return str_contains($fullName, $search);
}

function log_student_audit($studentId, $action, $details = []) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO student_audit (student_id, action, details, date_time) VALUES (?, ?, ?, ?)");
    $stmt->execute([$studentId, $action, json_encode($details), date('Y-m-d H:i:s')]);
}
