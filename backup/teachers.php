<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/utils.php';

require_role(['admin']);

$teachers = $pdo->query("SELECT * FROM teachers ORDER BY nom_fr ASC")->fetchAll();

include __DIR__ . '/includes/header.php';
?>
<div class="container-fluid">
    <div class="page-header">
        <h1 class="page-title text-gradient">Gestion des Enseignants</h1>
        <p class="page-subtitle mb-0">Ajoutez, modifiez et consultez les enseignants</p>
    </div>

    <div class="custom-card">
        <div class="custom-card-header d-flex justify-content-between align-items-center">
            <span><i class="fas fa-user-tie text-primary me-2"></i>Liste des enseignants</span>
            <span class="badge bg-primary"><?= count($teachers) ?> enseignants</span>
        </div>
        <div class="custom-card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>CIN</th>
                            <th>Nom & Prénom</th>
                            <th>Email</th>
                            <th>Téléphone</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($teachers as $t): ?>
                            <tr>
                                <td><code><?= htmlspecialchars($t['cin']) ?></code></td>
                                <td class="fw-bold"><?= htmlspecialchars($t['prenom_fr'] . ' ' . $t['nom_fr']) ?></td>
                                <td><?= htmlspecialchars($t['email']) ?></td>
                                <td><?= htmlspecialchars($t['phone'] ?? '-') ?></td>
                                <td class="text-end">
                                    <button class="btn btn-sm btn-outline-primary"><i class="fas fa-edit"></i> Modifier</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (count($teachers) === 0): ?>
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted">
                                    <i class="fas fa-users fa-3x mb-3"></i>
                                    <p class="mb-0">Aucun enseignant trouvé</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
