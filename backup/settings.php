<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/utils.php';

require_role(['admin']);

$success = '';
$error = '';

$default_keys = [
    'academic_year' => '2023-2024',
    'absence_warning_threshold' => '3',
    'contact_email' => 'admin@ensah.ma'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = "Jeton de sécurité invalide. Veuillez rafraîchir la page et réessayer.";
    } else {
        $settings = $_POST['settings'] ?? [];
        
        try {
            $pdo->beginTransaction();
            $stmtUpdate = $pdo->prepare("UPDATE config SET value = ? WHERE key = ?");
            $stmtInsert = $pdo->prepare("INSERT INTO config (key, value) VALUES (?, ?)");
            
            foreach ($settings as $key => $value) {
                $stmtUpdate->execute([$value, $key]);
                if ($stmtUpdate->rowCount() === 0) {
                    $stmtCheck = $pdo->prepare("SELECT 1 FROM config WHERE key = ?");
                    $stmtCheck->execute([$key]);
                    if (!$stmtCheck->fetch()) {
                        $stmtInsert->execute([$key, $value]);
                    }
                }
            }
            $pdo->commit();
            $success = "Paramètres mis à jour avec succès.";
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Erreur lors de la mise à jour des paramètres.";
        }
    }
}

// Ensure default keys exist in DB
foreach ($default_keys as $key => $val) {
    $stmt = $pdo->prepare("INSERT OR IGNORE INTO config (key, value) VALUES (?, ?)");
    $stmt->execute([$key, $val]);
}

$stmt = $pdo->query("SELECT * FROM config");
$config_rows = $stmt->fetchAll();
$current_settings = [];
foreach ($config_rows as $row) {
    $current_settings[$row['key']] = $row['value'];
}

include 'includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-gradient">Paramètres du Système</h2>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle me-2"></i><?= $success ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger"><i class="fas fa-exclamation-triangle me-2"></i><?= $error ?></div>
    <?php endif; ?>

    <div class="custom-card">
        <div class="custom-card-header">Configuration Générale</div>
        <div class="custom-card-body">
            <form method="POST">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label">Année Académique Courante</label>
                    <input type="text" name="settings[academic_year]" class="form-control" value="<?= htmlspecialchars($current_settings['academic_year'] ?? '') ?>" required>
                    <div class="form-text">Ex: 2023-2024</div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Seuil d'Avertissement (Absences)</label>
                    <input type="number" name="settings[absence_warning_threshold]" class="form-control" value="<?= htmlspecialchars($current_settings['absence_warning_threshold'] ?? '') ?>" required min="1">
                    <div class="form-text">Nombre d'absences non justifiées avant déclenchement d'une alerte.</div>
                </div>

                <div class="mb-4">
                    <label class="form-label">Email de Contact (Support)</label>
                    <input type="email" name="settings[contact_email]" class="form-control" value="<?= htmlspecialchars($current_settings['contact_email'] ?? '') ?>" required>
                </div>

                <button type="submit" class="btn btn-primary rounded-pill px-4"><i class="fas fa-save me-2"></i>Enregistrer les Paramètres</button>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
