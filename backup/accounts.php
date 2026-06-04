<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/utils.php';

require_role(['admin']);

$success = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = "Jeton de sécurité invalide. Veuillez rafraîchir la page et réessayer.";
    } else {
        // Toggle user status
        if (isset($_POST['action']) && $_POST['action'] === 'toggle_status') {
            $user_id = $_POST['user_id'] ?? null;
            if ($user_id) {
                $stmt = $pdo->prepare("SELECT enabled FROM users WHERE id = ?");
                $stmt->execute([$user_id]);
                $user = $stmt->fetch();
                if ($user) {
                    $new_status = $user['enabled'] ? 0 : 1;
                    $stmtUpdate = $pdo->prepare("UPDATE users SET enabled = ? WHERE id = ?");
                    $stmtUpdate->execute([$new_status, $user_id]);
                    $success = "Statut de l'utilisateur mis à jour !";
                }
            }
        }
        // Create new user
        elseif (isset($_POST['action']) && $_POST['action'] === 'create_user') {
            $login = trim($_POST['login'] ?? '');
            $password = $_POST['password'] ?? '';
            $role = $_POST['role'] ?? '';
            $fullName = trim($_POST['full_name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $refId = $_POST['ref_id'] ?? null;

            if (empty($login) || empty($password) || empty($role)) {
                $error = "Veuillez remplir tous les champs obligatoires (login, mot de passe, rôle) !";
            } else {
                // Check if login already exists
                $stmtCheck = $pdo->prepare("SELECT id FROM users WHERE login = ?");
                $stmtCheck->execute([$login]);
                if ($stmtCheck->fetch()) {
                    $error = "Ce nom d'utilisateur existe déjà !";
                } else {
                    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("INSERT INTO users (login, password_hash, role, ref_id, full_name, email, enabled, failed_attempts) VALUES (?, ?, ?, ?, ?, ?, 1, 0)");
                    $stmt->execute([$login, $passwordHash, $role, $refId, $fullName, $email]);
                    $success = "Compte utilisateur créé avec succès !";
                }
            }
        }
    }
}

// Récupérer les utilisateurs par rôle
$usersByRole = [
    'admin' => [],
    'teacher' => [],
    'student' => []
];

$stmtUsers = $pdo->query("SELECT id, login, password_hash, role, ref_id, enabled, failed_attempts, locked_until, full_name, email, photo_path FROM users ORDER BY role, login");
while ($user = $stmtUsers->fetch()) {
    $usersByRole[$user['role']][] = $user;
}

$teachers = $pdo->query("SELECT id, nom_fr, prenom_fr FROM teachers ORDER BY nom_fr")->fetchAll();
$students = $pdo->query("SELECT id, nom_fr, prenom_fr FROM students WHERE is_deleted = 0 ORDER BY nom_fr")->fetchAll();

include __DIR__ . '/includes/header.php';

// Couleurs par rôle
$roleColors = [
    'admin' => ['badge' => 'bg-danger', 'bg' => 'bg-danger bg-opacity-10', 'border' => 'border-danger', 'icon' => 'fa-user-shield'],
    'teacher' => ['badge' => 'bg-success', 'bg' => 'bg-success bg-opacity-10', 'border' => 'border-success', 'icon' => 'fa-chalkboard-teacher'],
    'student' => ['badge' => 'bg-primary', 'bg' => 'bg-primary bg-opacity-10', 'border' => 'border-primary', 'icon' => 'fa-user-graduate']
];

$roleTitles = [
    'admin' => 'Administrateurs',
    'teacher' => 'Enseignants',
    'student' => 'Étudiants'
];
?>
<div class="container-fluid">
    <div class="page-header">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
            <div>
                <h1 class="page-title text-gradient">Gestion des Comptes Utilisateurs</h1>
                <p class="page-subtitle mb-0">Créez, activez et désactivez les comptes par rôle</p>
            </div>
            <button class="btn btn-primary rounded-pill px-4 fw-semibold" data-bs-toggle="modal" data-bs-target="#createUserModal">
                <i class="fas fa-plus me-2"></i>Nouveau Compte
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
        <?php foreach ($roleTitles as $role => $title): 
            $colors = $roleColors[$role];
            $roleUsers = $usersByRole[$role];
        ?>
            <div class="col-lg-4">
                <div class="custom-card">
                    <div class="custom-card-header d-flex justify-content-between align-items-center border-0"
                         style="background: linear-gradient(135deg, var(--<?= $role === 'admin' ? 'danger' : ($role === 'teacher' ? 'success' : 'primary') ?>) 0%, var(--<?= $role === 'admin' ? 'danger' : ($role === 'teacher' ? 'success' : 'primary') ?>-dark) 100%); color: white;">
                        <div class="d-flex align-items-center gap-3">
                            <div class="p-2 rounded-circle" style="background: rgba(255,255,255,0.2);">
                                <i class="fas <?= $colors['icon'] ?>" style="font-size: 1.5rem;"></i>
                            </div>
                            <div>
                                <h5 class="mb-0 fw-bold"><?= $title ?></h5>
                            </div>
                        </div>
                        <span class="badge bg-white text-dark fw-bold"><?= count($roleUsers) ?></span>
                    </div>
                    <div class="custom-card-body p-0">
                        <?php if (count($roleUsers) > 0): ?>
                            <div class="list-group list-group-flush">
                                <?php foreach ($roleUsers as $user): ?>
                                    <div class="list-group-item d-flex justify-content-between align-items-center border-0 border-bottom border-light">
                                        <div class="d-flex align-items-center gap-3">
                                            <img src="<?= $user['photo_path'] ? htmlspecialchars($user['photo_path']) : 'https://ui-avatars.com/api/?name=' . urlencode($user['full_name'] ?? $user['login']) . '&background=' . ($role === 'admin' ? 'ef4444' : ($role === 'teacher' ? '10b981' : '3b82f6')) . '&color=fff' ?>" 
                                                 class="rounded-circle" style="width: 45px; height: 45px;">
                                            <div>
                                                <div class="fw-semibold"><?= htmlspecialchars($user['full_name'] ?? $user['login']) ?></div>
                                                <small class="text-muted">@<?= htmlspecialchars($user['login']) ?></small>
                                                <?php if ($user['email']): ?>
                                                    <div><small class="text-muted"><?= htmlspecialchars($user['email']) ?></small></div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <?php if ($user['enabled']): ?>
                                                <span class="badge bg-success bg-opacity-10 text-success border border-success px-3 py-1">Actif</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger px-3 py-1">Désactivé</span>
                                            <?php endif; ?>
                                            <form method="POST" class="d-inline">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="toggle_status">
                                                <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                                <button type="submit" class="btn btn-sm <?= $user['enabled'] ? 'btn-outline-danger' : 'btn-outline-success' ?>" 
                                                        <?= $user['id'] == $_SESSION['user_id'] ? 'disabled' : '' ?>
                                                        title="<?= $user['id'] == $_SESSION['user_id'] ? 'Vous ne pouvez pas désactiver votre propre compte' : ($user['enabled'] ? 'Désactiver' : 'Activer') ?>">
                                                    <i class="fas <?= $user['enabled'] ? 'fa-ban' : 'fa-check' ?>"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center text-muted py-4">
                                <i class="fas <?= $colors['icon'] ?> fa-2x mb-2 opacity-50"></i>
                                <p class="mb-0">Aucun <?= strtolower($title) ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Create User Modal -->
    <div class="modal fade" id="createUserModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold">
                        <i class="fas fa-user-plus me-2"></i>
                        Créer un nouveau compte
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="create_user">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label fw-semibold">Nom d'utilisateur (login)</label>
                                <input type="text" name="login" class="form-control" required placeholder="Ex: admin2">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold">Mot de passe</label>
                                <input type="password" name="password" class="form-control" required placeholder="Mot de passe sécurisé">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold">Rôle</label>
                                <select name="role" id="createUserRole" class="form-select" required onchange="toggleRefIdSelect()">
                                    <option value="">Choisir un rôle...</option>
                                    <option value="admin">Administrateur</option>
                                    <option value="teacher">Enseignant</option>
                                    <option value="student">Étudiant</option>
                                </select>
                            </div>
                            <div class="col-12" id="refIdContainer">
                                <label class="form-label fw-semibold" id="refIdLabel">Lier à (optionnel pour admin)</label>
                                <select name="ref_id" class="form-select" id="createUserRefId">
                                    <option value="">Sélectionner...</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Nom complet</label>
                                <input type="text" name="full_name" class="form-control" placeholder="Ex: Jean Dupont">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Email</label>
                                <input type="email" name="email" class="form-control" placeholder="Ex: jean@ensah.ma">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-check me-2"></i>Créer le compte
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Pass PHP data to JS
const teachers = <?= json_encode($teachers) ?>;
const students = <?= json_encode($students) ?>;

function toggleRefIdSelect() {
    const role = document.getElementById('createUserRole').value;
    const refIdContainer = document.getElementById('refIdContainer');
    const refIdSelect = document.getElementById('createUserRefId');
    const refIdLabel = document.getElementById('refIdLabel');
    
    refIdSelect.innerHTML = '<option value="">Sélectionner...</option>';
    
    if (role === 'teacher') {
        refIdLabel.textContent = 'Lier à un enseignant';
        teachers.forEach(t => {
            refIdSelect.innerHTML += `<option value="${t.id}">${t.prenom_fr} ${t.nom_fr}</option>`;
        });
    } else if (role === 'student') {
        refIdLabel.textContent = 'Lier à un étudiant';
        students.forEach(s => {
            refIdSelect.innerHTML += `<option value="${s.id}">${s.prenom_fr} ${s.nom_fr}</option>`;
        });
    } else {
        refIdLabel.textContent = 'Lier à (optionnel pour admin)';
    }
}

// Initialize on load
toggleRefIdSelect();
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
