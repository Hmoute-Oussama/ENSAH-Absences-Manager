<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/utils.php';

require_role();

$userRole = $_SESSION['user_role'];
$refId = $_SESSION['ref_id'];
$userId = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $userRole === 'student') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        die("Jeton de sécurité invalide. Veuillez rafraîchir la page et réessayer.");
    }
    $teacherId = (int)$_POST['teacher_id'];
    $dateAbsence = $_POST['date_absence'];
    $reason = trim($_POST['reason']);

    $stmt = $pdo->prepare("INSERT INTO permissions (student_id, teacher_id, date_absence, reason, status) VALUES (?, ?, ?, ?, 'pending')");
    $stmt->execute([$refId, $teacherId, $dateAbsence, $reason]);
    header("Location: permissions.php?success=1");
    exit();
}

$myPermissions = [];
if ($userRole === 'student') {
    $stmt = $pdo->prepare("SELECT p.*, t.nom_fr as teach_nom, t.prenom_fr as teach_prenom FROM permissions p JOIN teachers t ON p.teacher_id = t.id WHERE p.student_id = ? ORDER BY p.created_at DESC");
    $stmt->execute([$refId]);
    $myPermissions = $stmt->fetchAll();
} elseif ($userRole === 'teacher') {
    $stmt = $pdo->prepare("SELECT p.*, s.nom_fr, s.prenom_fr FROM permissions p JOIN students s ON p.student_id = s.id WHERE p.teacher_id = ? ORDER BY p.created_at DESC");
    $stmt->execute([$refId]);
    $myPermissions = $stmt->fetchAll();
}

$teachers = $pdo->query("SELECT id, nom_fr, prenom_fr FROM teachers ORDER BY nom_fr ASC")->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<div class="container-fluid">
    <h2 class="fw-bold mb-4">Demandes de Permissions</h2>

    <?php if ($userRole === 'student'): ?>
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="custom-card p-4">
                    <h5 class="fw-bold mb-3">Nouvelle Demande</h5>
                    <form method="POST">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label">Enseignant</label>
                            <select name="teacher_id" class="form-select" required>
                                <?php foreach($teachers as $t): ?>
                                    <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['nom_fr'] . ' ' . $t['prenom_fr']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Date prévue</label>
                            <input type="date" name="date_absence" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Motif</label>
                            <textarea name="reason" class="form-control" rows="4" required></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 fw-bold rounded-pill">Envoyer</button>
                    </form>
                </div>
            </div>
            <div class="col-lg-8">
    <?php endif; ?>

    <div class="custom-card">
        <div class="custom-card-header">Historique des demandes</div>
        <div class="custom-card-body p-0">
            <table class="table m-0">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th><?= $userRole === 'student' ? 'Enseignant' : 'Étudiant' ?></th>
                        <th>Motif</th>
                        <th>État</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($myPermissions as $p): ?>
                        <tr>
                            <td><?= date('d/m/Y', strtotime($p['date_absence'])) ?></td>
                            <td><?= $userRole === 'student' ? htmlspecialchars($p['teach_nom'] . ' ' . $p['teach_prenom']) : htmlspecialchars($p['nom_fr'] . ' ' . $p['prenom_fr']) ?></td>
                            <td><?= htmlspecialchars($p['reason']) ?></td>
                            <td>
                                <span class="badge <?= $p['status'] === 'approved' ? 'bg-success' : ($p['status'] === 'rejected' ? 'bg-danger' : 'bg-warning') ?>">
                                    <?= ucfirst($p['status']) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if ($userRole === 'student'): ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
