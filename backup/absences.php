<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/utils.php';

require_role();

$userRole = $_SESSION['user_role'];
$refId = $_SESSION['ref_id'];

// Load config
$stmtConfig = $pdo->query("SELECT * FROM config");
$config = [];
foreach ($stmtConfig as $row) {
    $config[$row['key']] = $row['value'];
}
$academicYear = $config['academic_year'] ?? '2023-2024';

$success = '';
$error = '';
$massarIdSearch = trim($_GET['massar_id'] ?? '');
$studentAbsences = [];
$studentInfo = null;

// Handle state change (admin only)
if ($userRole === 'admin' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_state') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = "Jeton de sécurité invalide. Veuillez rafraîchir la page et réessayer.";
    } else {
        $absenceId = $_POST['absence_id'] ?? null;
        $newState = $_POST['new_state'] ?? null;
        if ($absenceId && $newState) {
            $stmt = $pdo->prepare("UPDATE absences SET state = ? WHERE id = ?");
            $stmt->execute([$newState, $absenceId]);
            $success = "État de l'absence mis à jour avec succès !";
        }
    }
}

if ($userRole === 'student') {
    // Student sees their own absences
    $stmtAbs = $pdo->prepare("SELECT a.*, e.title as element_name, t.nom_fr as teacher_nom, t.prenom_fr as teacher_prenom 
                             FROM absences a 
                             JOIN elements e ON a.element_id = e.id 
                             LEFT JOIN teachers t ON a.teacher_id = t.id 
                             WHERE a.student_id = ? AND a.academic_year = ? 
                             ORDER BY a.date_time DESC");
    $stmtAbs->execute([$refId, $academicYear]);
    $studentAbsences = $stmtAbs->fetchAll();
    
    // Get student info
    $stmtMe = $pdo->prepare("SELECT s.*, l.title as level_title, f.title as filiere_title 
                             FROM students s 
                             JOIN levels l ON s.current_level_id = l.id 
                             JOIN filieres f ON l.filiere_id = f.id 
                             WHERE s.id = ?");
    $stmtMe->execute([$refId]);
    $studentInfo = $stmtMe->fetch();
} else {
    // Admin/Teacher can search by Massar ID
    if (!empty($massarIdSearch)) {
        $stmtS = $pdo->prepare("SELECT s.*, l.title as level_title FROM students s JOIN levels l ON s.current_level_id = l.id WHERE s.massar_id = ?");
        $stmtS->execute([$massarIdSearch]);
        $studentInfo = $stmtS->fetch();

        if ($studentInfo) {
            $stmtA = $pdo->prepare("SELECT a.*, e.title as element_name, t.nom_fr as teacher_nom, t.prenom_fr as teacher_prenom 
                                     FROM absences a 
                                     JOIN elements e ON a.element_id = e.id 
                                     LEFT JOIN teachers t ON a.teacher_id = t.id 
                                     WHERE a.student_id = ? AND a.academic_year = ? 
                                     ORDER BY a.date_time DESC");
            $stmtA->execute([$studentInfo['id'], $academicYear]);
            $studentAbsences = $stmtA->fetchAll();
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<div class="container-fluid">
    <div class="page-header">
        <h1 class="page-title text-gradient">Gestion des Absences</h1>
        <p class="page-subtitle mb-0">
            <?= $userRole === 'student' ? 'Consultez votre historique d\'absences' : 'Recherchez et gérez les absences des étudiants' ?>
        </p>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle me-2"></i><?= $success ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger"><i class="fas fa-exclamation-triangle me-2"></i><?= $error ?></div>
    <?php endif; ?>

    <?php if ($userRole !== 'student'): ?>
        <!-- Search Form for Admin/Teacher -->
        <div class="custom-card mb-4">
            <div class="custom-card-header">
                <i class="fas fa-search text-primary me-2"></i>Rechercher un étudiant
            </div>
            <div class="custom-card-body">
                <form method="GET" class="row g-3 align-items-end">
                    <div class="col-md-8">
                        <label class="form-label fw-semibold">Numéro Massar</label>
                        <input type="text" name="massar_id" class="form-control" value="<?= htmlspecialchars($massarIdSearch) ?>" placeholder="Ex: M123456789">
                    </div>
                    <div class="col-md-4">
                        <button type="submit" class="btn btn-primary w-100 fw-semibold">
                            <i class="fas fa-search me-2"></i>Rechercher
                        </button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($userRole === 'student' || $studentInfo): ?>
        <div class="row g-4 mb-4">
            <!-- Student Info Card -->
            <div class="col-lg-4">
                <div class="custom-card">
                    <div class="custom-card-body text-center">
                        <img src="https://ui-avatars.com/api/?name=<?= urlencode(($studentInfo['prenom_fr'] ?? '') . ' ' . ($studentInfo['nom_fr'] ?? '')) ?>&background=3b82f6&color=fff&size=120" 
                             class="rounded-circle mb-3">
                        <h4 class="fw-bold mb-1"><?= htmlspecialchars(($studentInfo['prenom_fr'] ?? '') . ' ' . ($studentInfo['nom_fr'] ?? '')) ?></h4>
                        <p class="text-muted mb-2">
                            <?= htmlspecialchars($studentInfo['level_title'] ?? '') ?> - <?= htmlspecialchars($studentInfo['filiere_title'] ?? '') ?>
                        </p>
                        <?php if ($userRole !== 'student'): ?>
                            <p class="small text-muted mb-0">
                                <i class="fas fa-id-card me-1"></i>Massar: <?= htmlspecialchars($studentInfo['massar_id']) ?>
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Absences Table -->
            <div class="col-lg-8">
                <div class="custom-card">
                    <div class="custom-card-header d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-history text-primary me-2"></i>Historique des Absences</span>
                        <span class="badge bg-primary"><?= count($studentAbsences) ?> absences</span>
                    </div>
                    <div class="custom-card-body p-0">
                        <div class="table-responsive">
                            <table class="table mb-0 align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Date & Heure</th>
                                        <th>Élément</th>
                                        <th>Type</th>
                                        <th>Enseignant</th>
                                        <th>État</th>
                                        <?php if ($userRole === 'admin'): ?>
                                            <th>Actions</th>
                                        <?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($studentAbsences) > 0): ?>
                                        <?php foreach ($studentAbsences as $abs): ?>
                                            <tr>
                                                <td><?= date('d/m/Y H:i', strtotime($abs['date_time'])) ?></td>
                                                <td class="fw-semibold"><?= htmlspecialchars($abs['element_name']) ?></td>
                                                <td><?= htmlspecialchars($abs['type_seance']) ?></td>
                                                <td><?= htmlspecialchars(($abs['teacher_prenom'] ?? '') . ' ' . ($abs['teacher_nom'] ?? 'Inconnu')) ?></td>
                                                <td>
                                                    <?php if ($abs['state'] === 'justifiée'): ?>
                                                        <span class="badge bg-success">Justifiée</span>
                                                    <?php elseif ($abs['state'] === 'annulée'): ?>
                                                        <span class="badge bg-secondary">Annulée</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-danger">Non justifiée</span>
                                                    <?php endif; ?>
                                                </td>
                                                <?php if ($userRole === 'admin'): ?>
                                                    <td>
                                                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#stateModal<?= $abs['id'] ?>">
                                                            Modifier
                                                        </button>
                                                        
                                                        <!-- State Change Modal -->
                                                        <div class="modal fade" id="stateModal<?= $abs['id'] ?>" tabindex="-1">
                                                            <div class="modal-dialog">
                                                                <div class="modal-content">
                                                                    <div class="modal-header">
                                                                        <h5 class="modal-title">Modifier l'état de l'absence</h5>
                                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                                    </div>
                                                                    <form method="POST">
                                                                        <?= csrf_field() ?>
                                                                        <input type="hidden" name="action" value="change_state">
                                                                        <input type="hidden" name="absence_id" value="<?= $abs['id'] ?>">
                                                                        <div class="modal-body">
                                                                            <div class="mb-3">
                                                                                <label class="form-label fw-semibold">Nouvel état</label>
                                                                                <select name="new_state" class="form-select" required>
                                                                                    <option value="non justifiée" <?= $abs['state'] === 'non justifiée' ? 'selected' : '' ?>>Non justifiée</option>
                                                                                    <option value="justifiée" <?= $abs['state'] === 'justifiée' ? 'selected' : '' ?>>Justifiée</option>
                                                                                    <option value="annulée" <?= $abs['state'] === 'annulée' ? 'selected' : '' ?>>Annulée</option>
                                                                                </select>
                                                                            </div>
                                                                        </div>
                                                                        <div class="modal-footer">
                                                                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button>
                                                                            <button type="submit" class="btn btn-primary">Enregistrer</button>
                                                                        </div>
                                                                    </form>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                <?php endif; ?>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="<?= $userRole === 'admin' ? 6 : 5 ?>" class="text-center py-5 text-muted">
                                                <i class="fas fa-check-circle fa-3x mb-3 text-success"></i>
                                                <p class="mb-0">Aucune absence enregistrée !</p>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
