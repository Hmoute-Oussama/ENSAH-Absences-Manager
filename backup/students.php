<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/utils.php';

require_role(['admin']);

$success = '';
$error = '';

// Handle soft delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = "Jeton de sécurité invalide. Veuillez rafraîchir la page et réessayer.";
    } else {
        $studentId = $_POST['student_id'] ?? null;
        if ($studentId) {
            $stmt = $pdo->prepare("UPDATE students SET is_deleted = 1, deleted_at = datetime('now') WHERE id = ?");
            $stmt->execute([$studentId]);
            $success = "Étudiant marqué comme supprimé avec succès !";
        }
    }
}

// Get all active levels first
$levels = $pdo->query("SELECT l.*, f.title as filiere_title, f.alias as filiere_alias FROM levels l JOIN filieres f ON l.filiere_id = f.id ORDER BY l.title ASC")->fetchAll();

// Get selected level
$selectedLevelId = $_GET['level_id'] ?? ($levels[0]['id'] ?? null);
$selectedLevel = null;
$students = [];

if ($selectedLevelId) {
    $stmtLevel = $pdo->prepare("SELECT l.*, f.title as filiere_title, f.alias as filiere_alias FROM levels l JOIN filieres f ON l.filiere_id = f.id WHERE l.id = ?");
    $stmtLevel->execute([$selectedLevelId]);
    $selectedLevel = $stmtLevel->fetch();

    if ($selectedLevel) {
        $stmt = $pdo->prepare("SELECT s.* FROM students s WHERE s.current_level_id = ? AND s.is_deleted = 0 ORDER BY s.nom_fr ASC");
        $stmt->execute([$selectedLevelId]);
        $students = $stmt->fetchAll();
    }
}

include __DIR__ . '/includes/header.php';
?>
<div class="container-fluid">
    <div class="page-header">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
            <div>
                <h1 class="page-title text-gradient">Gestion des Étudiants</h1>
                <p class="page-subtitle mb-0">Ajoutez, modifiez, consultez et archivez les étudiants</p>
            </div>
            <button class="btn btn-primary rounded-pill px-4 fw-semibold">
                <i class="fas fa-plus me-2"></i>Nouvel Étudiant
            </button>
        </div>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle me-2"></i><?= $success ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger"><i class="fas fa-exclamation-triangle me-2"></i><?= $error ?></div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Sidebar: Classes List -->
        <div class="col-lg-3">
            <div class="custom-card sticky-top" style="top: 100px;">
                <div class="custom-card-header bg-primary text-white">
                    <i class="fas fa-layer-group me-2"></i>Classes
                </div>
                <div class="custom-card-body p-0">
                    <div class="list-group list-group-flush">
                        <?php foreach ($levels as $level): ?>
                            <a href="?level_id=<?= $level['id'] ?>" 
                               class="list-group-item d-flex justify-content-between align-items-center border-0 <?= $level['id'] == $selectedLevelId ? 'bg-primary bg-opacity-10 text-primary fw-semibold' : '' ?>">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="fas fa-graduation-cap"></i>
                                    <div>
                                        <div class="fw-bold"><?= htmlspecialchars($level['title']) ?></div>
                                        <small class="text-muted"><?= htmlspecialchars($level['filiere_alias']) ?></small>
                                    </div>
                                </div>
                                <?php 
                                    $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM students WHERE current_level_id = ? AND is_deleted = 0");
                                    $stmtCount->execute([$level['id']]);
                                    $count = $stmtCount->fetchColumn();
                                ?>
                                <span class="badge <?= $level['id'] == $selectedLevelId ? 'bg-primary' : 'bg-secondary' ?>"><?= $count ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main: Students List -->
        <div class="col-lg-9">
            <?php if ($selectedLevel): ?>
                <div class="custom-card">
                    <div class="custom-card-header bg-gradient-primary text-white d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-0 fw-bold">
                                <i class="fas fa-users me-2"></i>
                                <?= htmlspecialchars($selectedLevel['title']) ?>
                            </h5>
                            <small class="opacity-75"><?= htmlspecialchars($selectedLevel['filiere_title']) ?></small>
                        </div>
                        <span class="badge bg-white text-primary fs-6 px-3 py-1">
                            <i class="fas fa-user-graduate me-1"></i><?= count($students) ?> étudiants
                        </span>
                    </div>
                    <div class="custom-card-body p-0">
                        <?php if (count($students) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover mb-0 align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th style="width: 50px;"></th>
                                            <th>Étudiant</th>
                                            <th>Numéro Massar</th>
                                            <th>Email</th>
                                            <th>CIN</th>
                                            <th class="text-end">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($students as $s): ?>
                                            <tr>
                                                <td>
                                                    <img src="https://ui-avatars.com/api/?name=<?= urlencode($s['prenom_fr'] . ' ' . $s['nom_fr']) ?>&background=3b82f6&color=fff&size=40" 
                                                         class="rounded-circle">
                                                </td>
                                                <td>
                                                    <div class="fw-semibold"><?= htmlspecialchars($s['prenom_fr'] . ' ' . $s['nom_fr']) ?></div>
                                                    <small class="text-muted"><?= htmlspecialchars($s['prenom_ar'] . ' ' . $s['nom_ar']) ?></small>
                                                </td>
                                                <td><code class="text-primary"><?= htmlspecialchars($s['massar_id']) ?></code></td>
                                                <td><?= htmlspecialchars($s['email']) ?></td>
                                                <td><?= htmlspecialchars($s['cin']) ?></td>
                                                <td class="text-end">
                                                    <button class="btn btn-sm btn-outline-primary me-1"><i class="fas fa-edit"></i></button>
                                                    <form method="POST" class="d-inline">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="student_id" value="<?= $s['id'] ?>">
                                                        <input type="hidden" name="level_id" value="<?= $selectedLevelId ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Êtes-vous sûr de vouloir archiver cet étudiant ?')">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <i class="fas fa-user-slash fa-4x mb-3 text-muted"></i>
                                <p class="text-muted mb-0">Aucun étudiant dans cette classe</p>
                                <button class="btn btn-primary mt-3 rounded-pill">
                                    <i class="fas fa-plus me-2"></i>Ajouter un étudiant
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php else: ?>
                <div class="custom-card">
                    <div class="custom-card-body text-center py-5">
                        <i class="fas fa-layer-group fa-4x mb-3 text-muted"></i>
                        <p class="text-muted mb-0">Aucune classe trouvée</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
