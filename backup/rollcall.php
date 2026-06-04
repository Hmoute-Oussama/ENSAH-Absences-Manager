<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/utils.php';

require_role(['teacher']);

$teacherId = $_SESSION['ref_id'];
$step = $_GET['step'] ?? 'select-class';
$elementId = isset($_GET['element_id']) ? (int)$_GET['element_id'] : 0;
$levelId = isset($_GET['level_id']) ? (int)$_GET['level_id'] : 0;

include __DIR__ . '/includes/header.php';
?>

<div class="container-fluid">
    <?php if ($step === 'select-class'): ?>
        <h1 class="page-title text-gradient">Faire l'Appel - Sélectionner une classe</h1>
        <div class="row g-4 mt-4">
            <?php
            $stmt = $pdo->prepare("
                SELECT DISTINCT l.id AS level_id, l.title AS level_title, f.alias AS filiere_alias, f.title AS filiere_title
                FROM teacher_element_assignments tea
                JOIN elements e ON tea.element_id = e.id
                JOIN modules m ON e.module_id = m.id
                JOIN levels l ON m.level_id = l.id
                JOIN filieres f ON l.filiere_id = f.id
                WHERE tea.teacher_id = ?
            ");
            $stmt->execute([$teacherId]);
            $levels = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (count($levels) > 0):
                foreach ($levels as $level):
            ?>
                <div class="col-md-4">
                    <a href="rollcall.php?step=select-element&level_id=<?= $level['level_id'] ?>" class="custom-card card-link">
                        <div class="custom-card-body">
                            <h5 class="fw-bold mb-0"><?= htmlspecialchars($level['level_title']) ?></h5>
                            <p class="text-muted mb-0">
                                <i class="fas fa-graduation-cap"></i>
                                <?= htmlspecialchars($level['filiere_title']) ?>
                                <span class="badge bg-primary ms-2"><?= htmlspecialchars($level['filiere_alias']) ?></span>
                            </p>
                        </div>
                    </a>
                </div>
            <?php endforeach; else: ?>
                <div class="col-12 text-center py-5">
                    <i class="fas fa-door-open fa-4x text-muted mb-4 opacity-50"></i>
                    <h5 class="text-muted mb-2">Aucune classe assignée</h5>
                    <p class="text-muted">Veuillez contacter l'administration.</p>
                </div>
            <?php endif; ?>
        </div>
    <?php elseif ($step === 'select-element'): ?>
        <div class="mb-3">
            <a href="rollcall.php" class="btn btn-outline-secondary rounded-pill btn-sm mb-3">
                <i class="fas fa-arrow-left"></i> Retour
            </a>
        </div>
        <h1 class="page-title text-gradient">Faire l'Appel - Sélectionner un élément</h1>
        <div class="row g-4 mt-4">
            <?php
            $stmt = $pdo->prepare("
                SELECT DISTINCT e.id, e.code, e.title, m.title AS module_title
                FROM teacher_element_assignments tea
                JOIN elements e ON tea.element_id = e.id
                JOIN modules m ON e.module_id = m.id
                WHERE tea.teacher_id = ? AND m.level_id = ?
            ");
            $stmt->execute([$teacherId, $levelId]);
            $elements = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($elements as $el):
            ?>
                <div class="col-md-4">
                    <a href="rollcall.php?step=rollcall&element_id=<?= $el['id'] ?>" class="custom-card card-link">
                        <div class="custom-card-body">
                            <h6 class="fw-bold text-muted mb-1"><?= htmlspecialchars($el['code']) ?></h6>
                            <h5 class="mb-0 fw-semibold"><?= htmlspecialchars($el['title']) ?></h5>
                            <span class="badge bg-secondary mt-2">
                                <?= htmlspecialchars($el['module_title']) ?>
                            </span>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php elseif ($step === 'rollcall'): ?>
        <div class="mb-3">
            <a href="rollcall.php?step=select-element&level_id=<?= $levelId ?>" class="btn btn-outline-secondary rounded-pill btn-sm mb-3">
                <i class="fas fa-arrow-left"></i> Retour
            </a>
        </div>
        <h1 class="page-title text-gradient">Faire l'Appel</h1>
        <form id="rollcall-form" method="POST" action="rollcall_save.php?element_id=<?= $elementId ?>" class="mt-4">
            <?= csrf_field() ?>
            <div class="custom-card mb-4">
                <div class="custom-card-header">
                    <i class="fas fa-clipboard-list text-primary me-2"></i>
                    Sélectionner le type de séance
                </div>
                <div class="custom-card-body">
                    <select name="type_seance" class="form-select" required>
                        <option value="Cours">Cours</option>
                        <option value="TD">TD</option>
                        <option value="TP">TP</option>
                        <option value="Visite">Visite</option>
                        <option value="Examen">Examen</option>
                    </select>
                </div>
            </div>
            <div class="custom-card">
                <div class="custom-card-header">
                    <i class="fas fa-users text-primary me-2"></i>
                    Liste des étudiants
                </div>
                <div class="custom-card-body">
                    <div class="row g-3" id="student-list">
                        <?php
                        $elementStmt = $pdo->prepare("
                            SELECT e.*, l.id AS level_id
                            FROM elements e
                            JOIN modules m ON e.module_id = m.id
                            WHERE e.id = ?
                        ");
                        $elementStmt->execute([$elementId]);
                        $element = $elementStmt->fetch(PDO::FETCH_ASSOC);

                        $studentsStmt = $pdo->prepare("
                            SELECT * FROM students
                            WHERE current_level_id = ? AND is_deleted = 0
                            ORDER BY nom_fr, prenom_fr
                        ");
                        $studentsStmt->execute([$element['level_id']]);
                        $students = $studentsStmt->fetchAll(PDO::FETCH_ASSOC);

                        if (count($students) > 0):
                            foreach ($students as $student):
                        ?>
                            <div class="col-md-4">
                                <div class="custom-card student-card" data-student-id="<?= $student['id'] ?>">
                                    <label for="absent-<?= $student['id'] ?>" class="w-100 mb-0">
                                        <div class="custom-card-body">
                                            <div class="d-flex align-items-center gap-3">
                                                <img src="https://ui-avatars.com/api/?name=<?= urlencode($student['prenom_fr'] . ' ' . $student['nom_fr']) ?>&background=3b82f6&color=fff&size=50" 
                                                     class="rounded-circle" style="width: 50px; height: 50px;">
                                                <div class="flex-grow-1">
                                                    <h6 class="mb-0 fw-semibold">
                                                        <?= htmlspecialchars($student['prenom_fr']) ?>
                                                        <?= htmlspecialchars($student['nom_fr']) ?>
                                                    </h6>
                                                    <small class="text-muted"><?= htmlspecialchars($student['massar_id']) ?></small>
                                                </div>
                                                <div class="status-icon">
                                                    <i class="fas fa-check-circle text-success fa-2x"></i>
                                                </div>
                                            </div>
                                        </div>
                                    </label>
                                    <input type="checkbox" name="absent_ids[]" value="<?= $student['id'] ?>"
                                           class="absent-checkbox d-none" id="absent-<?= $student['id'] ?>">
                                </div>
                            </div>
                        <?php endforeach; else: ?>
                            <div class="col-12 text-center text-muted py-5">
                                <i class="fas fa-user-graduate fa-4x opacity-50 mb-3"></i>
                                <p class="mb-0">Aucun étudiant dans cette classe</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="mt-4 d-flex gap-3 justify-content-end">
                <button type="button" id="toggle-all" class="btn btn-outline-secondary rounded-pill">
                    <i class="fas fa-toggle-off"></i> Basculer tout
                </button>
                <button type="submit" class="btn btn-success rounded-pill px-5 fw-semibold">
                    <i class="fas fa-check-circle"></i> Enregistrer l'appel
                </button>
            </div>
        </form>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const studentCards = document.querySelectorAll('.student-card');
    const absentCheckboxes = document.querySelectorAll('.absent-checkbox');
    const toggleAllBtn = document.getElementById('toggle-all');

    function updateCardState(card, isAbsent) {
        const statusIcon = card.querySelector('.status-icon i');
        if (isAbsent) {
            card.classList.add('bg-danger-light', 'border-danger');
            card.classList.remove('border-transparent');
            statusIcon.className = 'fas fa-times-circle text-danger fa-2x';
        } else {
            card.classList.remove('bg-danger-light', 'border-danger');
            card.classList.add('border-transparent');
            statusIcon.className = 'fas fa-check-circle text-success fa-2x';
        }
    }

    studentCards.forEach(function(card) {
        const checkbox = card.querySelector('.absent-checkbox');
        card.addEventListener('click', function(e) {
            if (e.target.tagName !== 'INPUT' && e.target.tagName !== 'LABEL') {
                checkbox.checked = !checkbox.checked;
            }
            updateCardState(card, checkbox.checked);
        });
        checkbox.addEventListener('change', function() {
            updateCardState(card, checkbox.checked);
        });
        updateCardState(card, checkbox.checked);
    });

    if (toggleAllBtn) {
        toggleAllBtn.addEventListener('click', function() {
            const allAbsent = Array.from(absentCheckboxes).every(cb => cb.checked);
            absentCheckboxes.forEach(function(cb, index) {
                cb.checked = !allAbsent;
                updateCardState(studentCards[index], cb.checked);
            });
        });
    }

    const form = document.getElementById('rollcall-form');
    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(form);
            fetch('rollcall_save.php', {
                method: 'POST',
                body: formData
            }).then(function(response) {
                if (response.ok) {
                    window.location.href = 'dashboard.php?rollcall_success=1';
                } else {
                    alert('Erreur lors de l\'enregistrement');
                }
            });
        });
    }
});
</script>

<style>
.student-card { border: 2px solid transparent; cursor: pointer; }
.student-card.bg-danger-light { background-color: #fff5f5; }
.student-card.border-danger { border-color: #ef4444; }
</style>

<?php include __DIR__ . '/includes/footer.php'; ?>
