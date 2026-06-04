<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/utils.php';

require_role();

$userRole = $_SESSION['user_role'];
$refId = $_SESSION['ref_id'];
$userId = $_SESSION['user_id'];

$details = [];
if ($userRole === 'admin') {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $details = $stmt->fetch();
} elseif ($userRole === 'teacher') {
    $stmt = $pdo->prepare("SELECT * FROM teachers WHERE id = ?");
    $stmt->execute([$refId]);
    $details = $stmt->fetch();
} else {
    $stmt = $pdo->prepare("SELECT s.*, l.title as level_title FROM students s JOIN levels l ON s.current_level_id = l.id WHERE s.id = ?");
    $stmt->execute([$refId]);
    $details = $stmt->fetch();
}

include __DIR__ . '/includes/header.php';
?>
<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="custom-card p-5">
                <div class="text-center mb-4">
                    <img src="https://ui-avatars.com/api/?name=<?= urlencode($userRole === 'admin' ? $details['full_name'] : $details['prenom_fr'] . ' ' . $details['nom_fr']) ?>&size=150" class="rounded-circle shadow-sm mb-3">
                    <h2 class="fw-bold"><?= $userRole === 'admin' ? htmlspecialchars($details['full_name']) : htmlspecialchars($details['prenom_fr'] . ' ' . $details['nom_fr']) ?></h2>
                    <span class="badge bg-primary rounded-pill px-3 py-2"><?= ucfirst($userRole) ?></span>
                </div>
                <hr>
                <div class="row g-4 mt-2">
                    <div class="col-md-6">
                        <label class="text-muted small fw-bold uppercase">Email</label>
                        <p class="fw-bold"><?= htmlspecialchars($details['email'] ?? 'Non renseigné') ?></p>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted small fw-bold uppercase">Téléphone</label>
                        <p class="fw-bold"><?= htmlspecialchars($details['phone'] ?? 'Non renseigné') ?></p>
                    </div>
                    <?php if ($userRole === 'student'): ?>
                        <div class="col-md-6">
                            <label class="text-muted small fw-bold uppercase">Classe</label>
                            <p class="fw-bold"><?= htmlspecialchars($details['level_title']) ?></p>
                        </div>
                        <div class="col-md-6">
                            <label class="text-muted small fw-bold uppercase">Code Massar</label>
                            <p class="fw-bold"><?= htmlspecialchars($details['massar_id']) ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
