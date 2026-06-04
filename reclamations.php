<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/utils.php';

require_role(['admin', 'teacher', 'student']);

$userRole = $_SESSION['user_role'];
$refId = $_SESSION['ref_id'];
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = "Jeton de sécurité invalide. Veuillez rafraîchir la page et réessayer.";
    } else {
        if ($userRole === 'student' && isset($_POST['action']) && $_POST['action'] === 'create') {
        $absence_id = $_POST['absence_id'] ?? null;
        $message = trim($_POST['message'] ?? '');
        
        if ($absence_id && !empty($message)) {
            // Verify absence belongs to student
            $stmt = $pdo->prepare("SELECT id FROM absences WHERE id = ? AND student_id = ? AND state = 'non justifiée'");
            $stmt->execute([$absence_id, $refId]);
            if ($stmt->fetch()) {
                $stmtInsert = $pdo->prepare("INSERT INTO reclamations (student_id, absence_id, message, created_at) VALUES (?, ?, ?, datetime('now'))");
                $stmtInsert->execute([$refId, $absence_id, $message]);
                $success = "Votre réclamation a été soumise avec succès.";
            } else {
                $error = "Absence invalide ou déjà justifiée.";
            }
        } else {
            $error = "Veuillez remplir tous les champs.";
        }
    } elseif ($userRole === 'admin' && isset($_POST['action']) && $_POST['action'] === 'resolve') {
        $reclamation_id = $_POST['reclamation_id'] ?? null;
        $response = trim($_POST['response'] ?? '');
        
        if ($reclamation_id && !empty($response)) {
            $stmtUpdate = $pdo->prepare("UPDATE reclamations SET response = ?, status = 'resolved' WHERE id = ?");
            $stmtUpdate->execute([$response, $reclamation_id]);
            $success = "Réclamation traitée avec succès.";
        } else {
            $error = "Veuillez fournir une réponse.";
        }
    }
    }
}

// Fetch data for view
if ($userRole === 'student') {
    $stmtMyReclamations = $pdo->prepare("
        SELECT r.*, a.date_time, e.title as element_title
        FROM reclamations r
        JOIN absences a ON r.absence_id = a.id
        LEFT JOIN elements e ON a.element_id = e.id
        WHERE r.student_id = ?
        ORDER BY r.created_at DESC
    ");
    $stmtMyReclamations->execute([$refId]);
    $reclamations = $stmtMyReclamations->fetchAll();
    
    // For the form dropdown
    $stmtAbs = $pdo->prepare("
        SELECT a.id, a.date_time, e.title as element_title 
        FROM absences a 
        LEFT JOIN elements e ON a.element_id = e.id 
        WHERE a.student_id = ? AND a.state = 'non justifiée' 
        AND a.id NOT IN (SELECT absence_id FROM reclamations WHERE student_id = ?)
    ");
    $stmtAbs->execute([$refId, $refId]);
    $absences = $stmtAbs->fetchAll();
} else {
    // Admin/Teacher view pending
    $reclamations = $pdo->query("
        SELECT r.*, a.date_time, e.title as element_title, s.nom_fr, s.prenom_fr
        FROM reclamations r
        JOIN absences a ON r.absence_id = a.id
        LEFT JOIN elements e ON a.element_id = e.id
        JOIN students s ON r.student_id = s.id
        ORDER BY CASE WHEN r.status = 'pending' THEN 0 ELSE 1 END, r.created_at DESC
    ")->fetchAll();
}

include 'includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-gradient">Gestion des Réclamations</h2>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle me-2"></i><?= $success ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger"><i class="fas fa-exclamation-triangle me-2"></i><?= $error ?></div>
    <?php endif; ?>

    <?php if ($userRole === 'student'): ?>
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="custom-card">
                    <div class="custom-card-header bg-primary text-white">Nouvelle Réclamation</div>
                    <div class="custom-card-body">
                        <form method="POST">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="create">
                            <div class="mb-3">
                                <label class="form-label">Sélectionner l'absence</label>
                                <select name="absence_id" class="form-select" required>
                                    <option value="">-- Choisir une absence --</option>
                                    <?php foreach ($absences as $abs): ?>
                                        <option value="<?= $abs['id'] ?>">
                                            <?= htmlspecialchars($abs['element_title'] ?? 'Inconnu') ?> - <?= date('d/m/Y H:i', strtotime($abs['date_time'])) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (count($absences) === 0): ?>
                                    <div class="form-text text-success">Aucune absence non justifiée à réclamer.</div>
                                <?php endif; ?>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Votre message</label>
                                <textarea name="message" class="form-control" rows="4" required placeholder="Expliquez la raison de votre réclamation..."></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary w-100 rounded-pill" <?= count($absences) === 0 ? 'disabled' : '' ?>>Soumettre</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="custom-card">
                    <div class="custom-card-header">Mes Réclamations</div>
                    <div class="custom-card-body p-0">
                        <ul class="list-group list-group-flush">
                            <?php foreach ($reclamations as $r): ?>
                                <li class="list-group-item p-4">
                                    <div class="d-flex justify-content-between mb-2">
                                        <h5 class="m-0 fw-bold"><?= htmlspecialchars($r['element_title'] ?? 'Absence') ?> - <?= date('d/m/Y H:i', strtotime($r['date_time'])) ?></h5>
                                        <?php if ($r['status'] === 'pending'): ?>
                                            <span class="badge bg-warning text-dark border border-warning">En attente</span>
                                        <?php else: ?>
                                            <span class="badge bg-success bg-opacity-10 text-success border border-success">Traitée</span>
                                        <?php endif; ?>
                                    </div>
                                    <p class="text-muted mb-2"><strong>Message:</strong> <?= nl2br(htmlspecialchars($r['message'])) ?></p>
                                    <?php if ($r['status'] === 'resolved'): ?>
                                        <div class="bg-light p-3 rounded border">
                                            <strong>Réponse:</strong> <?= nl2br(htmlspecialchars($r['response'])) ?>
                                        </div>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                            <?php if (count($reclamations) === 0): ?>
                                <li class="list-group-item p-4 text-center text-muted">Aucune réclamation trouvée.</li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="custom-card">
            <div class="custom-card-header">Toutes les Réclamations</div>
            <div class="custom-card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover m-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Étudiant</th>
                                <th>Absence</th>
                                <th>Message</th>
                                <th>Statut</th>
                                <?php if ($userRole === 'admin'): ?>
                                    <th>Actions</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reclamations as $r): ?>
                                <tr>
                                    <td><span class="fw-bold"><?= htmlspecialchars($r['prenom_fr'] . ' ' . $r['nom_fr']) ?></span></td>
                                    <td><?= htmlspecialchars($r['element_title'] ?? 'Inconnu') ?><br><small class="text-muted"><?= date('d/m/Y H:i', strtotime($r['date_time'])) ?></small></td>
                                    <td style="max-width: 300px;" class="text-truncate" title="<?= htmlspecialchars($r['message']) ?>"><?= htmlspecialchars($r['message']) ?></td>
                                    <td>
                                        <?php if ($r['status'] === 'pending'): ?>
                                            <span class="badge bg-warning text-dark border border-warning">En attente</span>
                                        <?php else: ?>
                                            <span class="badge bg-success bg-opacity-10 text-success border border-success">Traitée</span>
                                        <?php endif; ?>
                                    </td>
                                    <?php if ($userRole === 'admin'): ?>
                                        <td>
                                            <?php if ($r['status'] === 'pending'): ?>
                                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#resolveModal<?= $r['id'] ?>">Traiter</button>
                                                
                                                <!-- Modal -->
                                                <div class="modal fade" id="resolveModal<?= $r['id'] ?>" tabindex="-1">
                                                    <div class="modal-dialog">
                                                        <div class="modal-content">
                                                            <div class="modal-header">
                                                                <h5 class="modal-title">Traiter la réclamation</h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                            </div>
                                                            <form method="POST">
                                                                <?= csrf_field() ?>
                                                                <div class="modal-body">
                                                                    <input type="hidden" name="action" value="resolve">
                                                                    <input type="hidden" name="reclamation_id" value="<?= $r['id'] ?>">
                                                                    <p><strong>Message de l'étudiant:</strong><br><?= nl2br(htmlspecialchars($r['message'])) ?></p>
                                                                    <div class="mb-3">
                                                                        <label class="form-label">Votre Réponse</label>
                                                                        <textarea name="response" class="form-control" rows="4" required></textarea>
                                                                    </div>
                                                                </div>
                                                                <div class="modal-footer">
                                                                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button>
                                                                    <button type="submit" class="btn btn-primary">Envoyer la réponse</button>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php else: ?>
                                                <button type="button" class="btn btn-sm btn-light" disabled title="Déjà traitée"><i class="fas fa-check text-success"></i></button>
                                            <?php endif; ?>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (count($reclamations) === 0): ?>
                                <tr>
                                    <td colspan="<?= $userRole === 'admin' ? 5 : 4 ?>" class="text-center py-4 text-muted">Aucune réclamation.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
