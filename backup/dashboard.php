<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/utils.php';

require_role();

$userRole = $_SESSION['user_role'];
$userId = $_SESSION['user_id'];
$refId = $_SESSION['ref_id'];

// Load config from DB
$stmtConfig = $pdo->query("SELECT * FROM config");
$config = [];
foreach ($stmtConfig as $row) {
    $config[$row['key']] = $row['value'];
}
$academicYear = $config['academic_year'] ?? '2023-2024';

$stats = [];
if ($userRole === 'admin') {
    $stats['students'] = $pdo->query("SELECT COUNT(*) FROM students WHERE is_deleted = 0")->fetchColumn();
    $stats['teachers'] = $pdo->query("SELECT COUNT(*) FROM teachers")->fetchColumn();
    $stats['absences'] = $pdo->query("SELECT COUNT(*) FROM absences WHERE academic_year = '$academicYear'")->fetchColumn();
    $stats['reclamations'] = $pdo->query("SELECT COUNT(*) FROM reclamations WHERE status = 'pending'")->fetchColumn();
    
    $warningThreshold = (int)($config['absence_warning_threshold'] ?? 3);
    $warningStudents = $pdo->query("SELECT s.nom_fr, s.prenom_fr, COUNT(a.id) as count 
                                    FROM students s 
                                    JOIN absences a ON s.id = a.student_id 
                                    WHERE a.state = 'non justifiée' AND a.academic_year = '$academicYear'
                                    GROUP BY s.id HAVING count >= $warningThreshold")->fetchAll();
} elseif ($userRole === 'teacher') {
    // Get teacher's info
    $stmtTeacher = $pdo->prepare("SELECT * FROM teachers WHERE id = ?");
    $stmtTeacher->execute([$refId]);
    $teacherInfo = $stmtTeacher->fetch() ?: [
        'nom_fr' => '',
        'prenom_fr' => '',
        'email' => ''
    ];

    // Initialize variables to avoid errors
    $assignedLevels = [];
    $assignedElements = [];
    $recentAbsences = [];
    
    try {
        // Get teacher's assigned levels
        $stmtAssignments = $pdo->prepare("SELECT DISTINCT l.id as level_id, l.title as level_title, f.id as filiere_id, f.title as filiere_title, f.alias as filiere_alias
                                           FROM teacher_element_assignments a
                                           JOIN elements e ON a.element_id = e.id
                                           JOIN modules m ON e.module_id = m.id
                                           JOIN levels l ON m.level_id = l.id
                                           JOIN filieres f ON l.filiere_id = f.id
                                           WHERE a.teacher_id = ?
                                           ORDER BY f.title, l.title");
        $stmtAssignments->execute([$refId]);
        $assignedLevels = $stmtAssignments->fetchAll();

        // Get all assigned elements
        $stmtElements = $pdo->prepare("SELECT a.id as assignment_id, e.id as element_id, e.code as element_code, e.title as element_title, m.id as module_id, m.code as module_code, m.title as module_title, l.id as level_id, l.title as level_title, f.id as filiere_id, f.title as filiere_title, f.alias as filiere_alias
                                        FROM teacher_element_assignments a
                                        JOIN elements e ON a.element_id = e.id
                                        JOIN modules m ON e.module_id = m.id
                                        JOIN levels l ON m.level_id = l.id
                                        JOIN filieres f ON l.filiere_id = f.id
                                        WHERE a.teacher_id = ?
                                        ORDER BY f.title, l.title, m.title, e.title");
        $stmtElements->execute([$refId]);
        $assignedElements = $stmtElements->fetchAll();
    } catch (Exception $e) {
        // If table doesn't exist, just leave empty
    }

    // Calculate stats for teacher
    $stats['my_absences'] = 0;
    $stats['justified'] = 0;
    $stats['unjustified'] = 0;
    $stats['permission_requests'] = 0;
    
    try {
        $stmtAbs = $pdo->prepare("SELECT COUNT(*) FROM absences WHERE teacher_id = ? AND academic_year = ?");
        $stmtAbs->execute([$refId, $academicYear]);
        $stats['my_absences'] = $stmtAbs->fetchColumn();
        
        $stmtJust = $pdo->prepare("SELECT COUNT(*) FROM absences WHERE teacher_id = ? AND state = 'justifiée' AND academic_year = ?");
        $stmtJust->execute([$refId, $academicYear]);
        $stats['justified'] = $stmtJust->fetchColumn();
        
        $stmtUnjust = $pdo->prepare("SELECT COUNT(*) FROM absences WHERE teacher_id = ? AND state = 'non justifiée' AND academic_year = ?");
        $stmtUnjust->execute([$refId, $academicYear]);
        $stats['unjustified'] = $stmtUnjust->fetchColumn();
    } catch (Exception $e) {
        // Leave as 0 if table/columns missing
    }
    
    try {
        $stmtPerm = $pdo->prepare("SELECT COUNT(*) FROM permission_requests WHERE teacher_id = ? AND status = 'pending'");
        $stmtPerm->execute([$refId]);
        $stats['permission_requests'] = $stmtPerm->fetchColumn();
    } catch (Exception $e) {
        // Leave as 0
    }

    // Get recent absences
    try {
        $stmtRecent = $pdo->prepare("SELECT a.*, s.nom_fr, s.prenom_fr, e.title as element_title, l.title as level_title
                                      FROM absences a
                                      JOIN students s ON a.student_id = s.id
                                      JOIN elements e ON a.element_id = e.id
                                      JOIN levels l ON s.current_level_id = l.id
                                      WHERE a.teacher_id = ? AND a.academic_year = ?
                                      ORDER BY a.date_time DESC
                                      LIMIT 5");
        $stmtRecent->execute([$refId, $academicYear]);
        $recentAbsences = $stmtRecent->fetchAll();
    } catch (Exception $e) {
        $recentAbsences = [];
    }
} else {
    $stats['total'] = $pdo->prepare("SELECT COUNT(*) FROM absences WHERE student_id = ? AND academic_year = ?");
    $stats['total']->execute([$refId, $academicYear]);
    $totalAbs = $stats['total']->fetchColumn();

    $stats['justified'] = $pdo->prepare("SELECT COUNT(*) FROM absences WHERE student_id = ? AND state = 'justifiée' AND academic_year = ?");
    $stats['justified']->execute([$refId, $academicYear]);
    $justifiedAbs = $stats['justified']->fetchColumn();
    
    $unjustifiedAbs = $totalAbs - $justifiedAbs;
    
    $stmtMe = $pdo->prepare("SELECT s.*, l.title as class_name, f.title as filiere_name, f.alias as filiere_alias,
                                    t.nom_fr as coord_nom, t.prenom_fr as coord_prenom, t.email as coord_email
                             FROM students s 
                             JOIN levels l ON s.current_level_id = l.id 
                             JOIN filieres f ON l.filiere_id = f.id
                             LEFT JOIN teachers t ON f.coordinator_id = t.id
                             WHERE s.id = ?");
    $stmtMe->execute([$refId]);
    $classDetails = $stmtMe->fetch();
}

include __DIR__ . '/includes/header.php';
?>

<!-- Roll call success message -->
<?php if (isset($_GET['rollcall_success'])): ?>
    <div class="alert alert-success custom-card border-0 mb-4 shadow-sm fade show">
        <div class="d-flex align-items-center gap-3">
            <i class="fas fa-check-circle fa-2x"></i>
            <div class="flex-grow-1">
                <h5 class="fw-bold mb-1">Appel enregistré avec succès !</h5>
                <p class="mb-0 text-muted">
                    <?php 
                    $absentCount = (int)($_GET['count'] ?? 0);
                    if ($absentCount === 0) {
                        echo "Tous les étudiants sont présents ! 🎉";
                    } else {
                        echo "$absentCount absence(s) enregistrée(s).";
                    }
                    ?>
                </p>
            </div>
            <a href="absences.php" class="btn btn-sm btn-outline-success rounded-pill">
                Voir l'historique
            </a>
        </div>
    </div>
<?php endif; ?>

<?php if ($userRole === 'admin'): ?>
    <div class="page-header">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
            <div>
                <h1 class="page-title text-gradient">Tableau de Bord Administrateur</h1>
                <p class="page-subtitle mb-0">Bienvenue, <?= htmlspecialchars($_SESSION['user_name']) ?> ! Gérez votre école efficacement.</p>
            </div>
            <span class="badge bg-primary-light text-primary fw-bold px-4 py-2 rounded-pill" style="font-size: 0.95rem;">
                <i class="fas fa-calendar-alt me-2"></i>Année Académique: <?= $academicYear ?>
            </span>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="row g-4 mb-5">
        <div class="col-xl-3 col-md-6">
            <div class="custom-card custom-card-body stat-card primary">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-muted mb-2 fw-semibold">Étudiants Actifs</p>
                        <h2 class="fw-bold mb-0" style="font-size: 2.5rem;"><?= $stats['students'] ?></h2>
                    </div>
                    <div class="stat-icon primary">
                        <i class="fas fa-user-graduate"></i>
                    </div>
                </div>
                <div class="mt-3 d-flex align-items-center text-success small fw-semibold">
                    <i class="fas fa-check-circle me-1"></i>Tous inscrits
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="custom-card custom-card-body stat-card success">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-muted mb-2 fw-semibold">Enseignants</p>
                        <h2 class="fw-bold mb-0" style="font-size: 2.5rem;"><?= $stats['teachers'] ?></h2>
                    </div>
                    <div class="stat-icon success">
                        <i class="fas fa-chalkboard-teacher"></i>
                    </div>
                </div>
                <div class="mt-3 d-flex align-items-center text-success small fw-semibold">
                    <i class="fas fa-check-circle me-1"></i>Tous actifs
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="custom-card custom-card-body stat-card danger">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-muted mb-2 fw-semibold">Absences (Année)</p>
                        <h2 class="fw-bold mb-0" style="font-size: 2.5rem;"><?= $stats['absences'] ?></h2>
                    </div>
                    <div class="stat-icon danger">
                        <i class="fas fa-calendar-times"></i>
                    </div>
                </div>
                <div class="mt-3 d-flex align-items-center text-muted small fw-semibold">
                    <i class="fas fa-info-circle me-1"></i>À surveiller
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="custom-card custom-card-body stat-card info">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-muted mb-2 fw-semibold">Réclamations en Attente</p>
                        <h2 class="fw-bold mb-0" style="font-size: 2.5rem;"><?= $stats['reclamations'] ?></h2>
                    </div>
                    <div class="stat-icon info">
                        <i class="fas fa-inbox"></i>
                    </div>
                </div>
                <div class="mt-3 d-flex align-items-center text-warning small fw-semibold">
                    <i class="fas fa-exclamation-triangle me-1"></i>À traiter
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="row g-4 mb-4">
        <!-- Alertes d'Absence -->
        <div class="col-lg-8">
            <div class="custom-card">
                <div class="custom-card-header">
                    <span><i class="fas fa-exclamation-triangle text-warning me-2"></i>Alertes d'Absence (≥ <?= $warningThreshold ?> non justifiées)</span>
                    <span class="badge bg-danger"><?= count($warningStudents) ?> étudiants</span>
                </div>
                <div class="custom-card-body p-0">
                    <div class="table-responsive">
                        <table class="table mb-0">
                            <thead>
                                <tr>
                                    <th>Étudiant</th>
                                    <th>Nombre d'Absences</th>
                                    <th>Statut</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($warningStudents) > 0): ?>
                                    <?php foreach($warningStudents as $ws): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center gap-3">
                                                    <img src="https://ui-avatars.com/api/?name=<?= urlencode($ws['prenom_fr'] . ' ' . $ws['nom_fr']) ?>&background=3b82f6&color=fff" 
                                                         class="rounded-circle" style="width: 40px; height: 40px;">
                                                    <div>
                                                        <div class="fw-bold"><?= htmlspecialchars($ws['prenom_fr'] . ' ' . $ws['nom_fr']) ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-danger"><?= $ws['count'] ?> absences</span>
                                            </td>
                                            <td>
                                                <span class="badge bg-warning-light text-warning">À surveiller</span>
                                            </td>
                                            <td>
                                                <a href="absences.php" class="btn btn-sm btn-primary rounded-pill px-3">
                                                    <i class="fas fa-eye me-1"></i>Voir
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-5 text-muted">
                                            <i class="fas fa-check-circle fa-3x mb-3 text-success"></i>
                                            <p class="mb-0">Aucune alerte pour le moment !</p>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="col-lg-4">
            <div class="custom-card mb-4">
                <div class="custom-card-header">
                    <i class="fas fa-bolt text-primary me-2"></i>Actions Rapides
                </div>
                <div class="custom-card-body">
                    <div class="d-grid gap-3">
                        <a href="students.php" class="quick-action-btn">
                            <div class="quick-action-icon" style="background: var(--primary-light); color: var(--primary);">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="flex-grow-1">
                                <div class="fw-semibold">Gérer Étudiants</div>
                                <small class="text-muted">Ajouter, modifier, consulter</small>
                            </div>
                            <i class="fas fa-chevron-right text-muted"></i>
                        </a>
                        <a href="teachers.php" class="quick-action-btn">
                            <div class="quick-action-icon" style="background: var(--success-light); color: var(--success);">
                                <i class="fas fa-user-tie"></i>
                            </div>
                            <div class="flex-grow-1">
                                <div class="fw-semibold">Gérer Enseignants</div>
                                <small class="text-muted">Gestion du corps enseignant</small>
                            </div>
                            <i class="fas fa-chevron-right text-muted"></i>
                        </a>
                        <a href="pedagogy.php" class="quick-action-btn">
                            <div class="quick-action-icon" style="background: var(--warning-light); color: var(--warning);">
                                <i class="fas fa-book"></i>
                            </div>
                            <div class="flex-grow-1">
                                <div class="fw-semibold">Structure Pédagogique</div>
                                <small class="text-muted">Filières, niveaux, modules</small>
                            </div>
                            <i class="fas fa-chevron-right text-muted"></i>
                        </a>
                        <a href="accounts.php" class="quick-action-btn">
                            <div class="quick-action-icon" style="background: var(--info-light); color: var(--info);">
                                <i class="fas fa-user-shield"></i>
                            </div>
                            <div class="flex-grow-1">
                                <div class="fw-semibold">Comptes Utilisateurs</div>
                                <small class="text-muted">Gestion des accès</small>
                            </div>
                            <i class="fas fa-chevron-right text-muted"></i>
                        </a>
                    </div>
                </div>
            </div>

            <div class="custom-card">
                <div class="custom-card-header">
                    <i class="fas fa-cog text-secondary me-2"></i>Paramètres
                </div>
                <div class="custom-card-body">
                    <a href="settings.php" class="btn btn-outline-primary w-100 rounded-pill py-3 fw-semibold">
                        <i class="fas fa-sliders-h me-2"></i>Configurer le système
                    </a>
                </div>
            </div>
        </div>
    </div>

<?php elseif ($userRole === 'teacher'): ?>
    <div class="page-header">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
            <div>
                <h1 class="page-title text-gradient">Tableau de Bord Enseignant</h1>
                <p class="page-subtitle mb-0">Bienvenue, <?= htmlspecialchars($teacherInfo['prenom_fr'] . ' ' . $teacherInfo['nom_fr']) ?> ! Gère tes absences et classes.</p>
            </div>
            <span class="badge bg-primary-light text-primary fw-bold px-4 py-2 rounded-pill" style="font-size: 0.95rem;">
                <i class="fas fa-calendar-alt me-2"></i>Année Académique: <?= $academicYear ?>
            </span>
        </div>
    </div>

    <!-- Welcome Card -->
    <div class="mb-4" style="background: linear-gradient(135deg, var(--success), #059669); color: white; padding: 32px; border-radius: var(--radius-lg); display: flex; align-items: center; gap: 24px; box-shadow: var(--shadow-lg);">
        <img src="https://ui-avatars.com/api/?name=<?= urlencode($teacherInfo['prenom_fr'] . ' ' . $teacherInfo['nom_fr']) ?>&background=fff&color=10b981&size=100" class="rounded-circle border-3 border-white" style="width: 100px; height: 100px;">
        <div class="flex-grow-1">
            <p class="m-0 opacity-85 mb-1">Bonjour,</p>
            <h2 class="m-0 fw-bold"><?= htmlspecialchars($teacherInfo['prenom_fr'] . ' ' . $teacherInfo['nom_fr']) ?></h2>
            <p class="m-0 mt-1 opacity-90"><i class="fas fa-envelope me-2"></i><?= htmlspecialchars($teacherInfo['email']) ?></p>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="row g-4 mb-5">
        <div class="col-xl-3 col-md-6">
            <div class="custom-card custom-card-body stat-card primary">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-muted mb-2 fw-semibold">Total Absences</p>
                        <h2 class="fw-bold mb-0" style="font-size: 2.5rem;"><?= $stats['my_absences'] ?></h2>
                    </div>
                    <div class="stat-icon primary">
                        <i class="fas fa-calendar-times"></i>
                    </div>
                </div>
                <div class="mt-3 d-flex align-items-center text-muted small fw-semibold">
                    <i class="fas fa-info-circle me-1"></i>Enregistrées cette année
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="custom-card custom-card-body stat-card success">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-muted mb-2 fw-semibold">Justifiées</p>
                        <h2 class="fw-bold mb-0" style="font-size: 2.5rem;"><?= $stats['justified'] ?></h2>
                    </div>
                    <div class="stat-icon success">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
                <div class="mt-3 d-flex align-items-center text-success small fw-semibold">
                    <i class="fas fa-check-circle me-1"></i>Acceptées
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="custom-card custom-card-body stat-card danger">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-muted mb-2 fw-semibold">Non Justifiées</p>
                        <h2 class="fw-bold mb-0" style="font-size: 2.5rem;"><?= $stats['unjustified'] ?></h2>
                    </div>
                    <div class="stat-icon danger">
                        <i class="fas fa-times-circle"></i>
                    </div>
                </div>
                <div class="mt-3 d-flex align-items-center text-danger small fw-semibold">
                    <i class="fas fa-exclamation-triangle me-1"></i>À traiter
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="custom-card custom-card-body stat-card warning">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-muted mb-2 fw-semibold">Demandes Permissions</p>
                        <h2 class="fw-bold mb-0" style="font-size: 2.5rem;"><?= $stats['permission_requests'] ?></h2>
                    </div>
                    <div class="stat-icon warning">
                        <i class="fas fa-file-signature"></i>
                    </div>
                </div>
                <div class="mt-3 d-flex align-items-center text-warning small fw-semibold">
                    <i class="fas fa-clock me-1"></i>En attente
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Mes Classes -->
        <div class="col-lg-6">
            <div class="custom-card">
                <div class="custom-card-header">
                    <span><i class="fas fa-door-open text-success me-2"></i>Mes Classes & Éléments</span>
                </div>
                <div class="custom-card-body">
                    <?php if (count($assignedElements) > 0): ?>
                        <div class="accordion" id="accordionClasses">
                            <?php 
                            $currentLevelId = null;
                            foreach($assignedElements as $element): 
                                if ($element['level_id'] !== $currentLevelId):
                                    if ($currentLevelId !== null): echo '</ul></div></div></div>'; endif;
                                    $currentLevelId = $element['level_id'];
                            ?>
                                    <div class="accordion-item mb-3" style="border-radius: var(--radius-md); border: 1px solid var(--border-color); overflow: hidden;">
                                        <h2 class="accordion-header" id="heading-<?= $element['level_id'] ?>">
                                            <button class="accordion-button collapsed fw-semibold" type="button" 
                                                    data-bs-toggle="collapse" data-bs-target="#collapse-<?= $element['level_id'] ?>"
                                                    style="background: var(--success-light) !important; color: var(--success);">
                                                <i class="fas fa-users me-2"></i>
                                                <?= htmlspecialchars($element['level_title']) ?> (<?= htmlspecialchars($element['filiere_alias']) ?>)
                                            </button>
                                        </h2>
                                        <div id="collapse-<?= $element['level_id'] ?>" class="accordion-collapse collapse" data-bs-parent="#accordionClasses">
                                            <div class="accordion-body">
                                                <ul class="list-group list-group-flush">
                            <?php endif; ?>
                                                    <li class="list-group-item d-flex justify-content-between align-items-center" style="border-color: var(--border-color);">
                                                        <div>
                                                            <strong><?= htmlspecialchars($element['element_code']) ?></strong> - <?= htmlspecialchars($element['element_title']) ?>
                                                            <br>
                                                            <small class="text-muted"><?= htmlspecialchars($element['module_code']) ?> - <?= htmlspecialchars($element['module_title']) ?></small>
                                                        </div>
                                                        <a href="rollcall.php?element_id=<?= $element['element_id'] ?>" class="btn btn-sm btn-success rounded-pill">
                                                            <i class="fas fa-clipboard-check me-1"></i>Faire Appel
                                                        </a>
                                                    </li>
                            <?php endforeach; ?>
                            <?php if ($currentLevelId !== null): ?></ul></div></div></div><?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center text-muted py-5">
                            <i class="fas fa-door-open fa-3x mb-3 opacity-50"></i>
                            <p class="mb-0">Aucune classe assignée pour le moment</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Dernières Absences -->
        <div class="col-lg-6">
            <div class="custom-card">
                <div class="custom-card-header d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-history text-primary me-2"></i>Dernières Absences Enregistrées</span>
                    <a href="absences.php" class="btn btn-sm btn-outline-primary rounded-pill">Voir Toutes</a>
                </div>
                <div class="custom-card-body p-0">
                    <?php if (count($recentAbsences) > 0): ?>
                        <div class="table-responsive">
                            <table class="table mb-0 align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Étudiant</th>
                                        <th>Classe</th>
                                        <th>Élément</th>
                                        <th>État</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($recentAbsences as $abs): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center gap-3">
                                                    <img src="https://ui-avatars.com/api/?name=<?= urlencode($abs['prenom_fr'] . ' ' . $abs['nom_fr']) ?>&background=3b82f6&color=fff" 
                                                         class="rounded-circle" style="width: 40px; height: 40px;">
                                                    <span class="fw-semibold"><?= htmlspecialchars($abs['prenom_fr'] . ' ' . $abs['nom_fr']) ?></span>
                                                </div>
                                            </td>
                                            <td><?= htmlspecialchars($abs['level_title']) ?></td>
                                            <td class="text-truncate" style="max-width: 150px;" title="<?= htmlspecialchars($abs['element_title']) ?>">
                                                <?= htmlspecialchars($abs['element_title']) ?>
                                            </td>
                                            <td>
                                                <?php if ($abs['state'] === 'justifiée'): ?>
                                                    <span class="badge bg-success bg-opacity-10 text-success border border-success">Justifiée</span>
                                                <?php elseif ($abs['state'] === 'annulée'): ?>
                                                    <span class="badge bg-secondary">Annulée</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger">Non Justifiée</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center text-muted py-5">
                            <i class="fas fa-check-circle fa-3x mb-3 text-success"></i>
                            <p class="mb-0">Aucune absence enregistrée pour le moment</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="row g-4 mt-4">
        <div class="col-lg-4">
            <div class="custom-card">
                <div class="custom-card-header">
                    <i class="fas fa-bolt text-warning me-2"></i>Actions Rapides
                </div>
                <div class="custom-card-body d-grid gap-3">
                    <a href="rollcall.php" class="btn btn-success rounded-pill py-3 fw-semibold">
                        <i class="fas fa-clipboard-check me-2"></i>Faire l'Appel
                    </a>
                    <a href="absences.php" class="btn btn-outline-primary rounded-pill py-3 fw-semibold">
                        <i class="fas fa-history me-2"></i>Historique des Absences
                    </a>
                    <a href="permissions.php" class="btn btn-outline-secondary rounded-pill py-3 fw-semibold">
                        <i class="fas fa-file-signature me-2"></i>Gérer Demandes
                    </a>
                </div>
            </div>
        </div>
    </div>

<?php elseif ($userRole === 'student'): ?>
    <div class="page-header">
        <h1 class="page-title text-gradient">Mon Tableau de Bord</h1>
        <p class="page-subtitle mb-0">Bienvenue, <?= htmlspecialchars($_SESSION['user_name']) ?> ! Suivez vos absences ici.</p>
    </div>

    <div class="student-welcome-card mb-4" style="background: linear-gradient(135deg, var(--primary), var(--secondary)); color: white; padding: 32px; border-radius: var(--radius-lg); display: flex; align-items: center; gap: 24px; box-shadow: var(--shadow-lg);">
        <img src="https://ui-avatars.com/api/?name=<?= urlencode($_SESSION['user_name']) ?>&background=fff&color=3b82f6" class="rounded-circle border-3 border-white" style="width: 90px; height: 90px;">
        <div>
            <p class="m-0 opacity-85 mb-1">Bonjour,</p>
            <h2 class="m-0 fw-bold"><?= htmlspecialchars($_SESSION['user_name']) ?></h2>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="custom-card custom-card-body stat-card primary">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-muted mb-2 fw-semibold">Total Absences</p>
                        <h2 class="fw-bold mb-0" style="font-size: 2.5rem;"><?= $totalAbs ?></h2>
                    </div>
                    <div class="stat-icon primary">
                        <i class="fas fa-calendar"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="custom-card custom-card-body stat-card success">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-muted mb-2 fw-semibold">Justifiées</p>
                        <h2 class="fw-bold mb-0" style="font-size: 2.5rem;"><?= $justifiedAbs ?></h2>
                    </div>
                    <div class="stat-icon success">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="custom-card custom-card-body stat-card danger">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-muted mb-2 fw-semibold">Non Justifiées</p>
                        <h2 class="fw-bold mb-0" style="font-size: 2.5rem;"><?= $unjustifiedAbs ?></h2>
                    </div>
                    <div class="stat-icon danger">
                        <i class="fas fa-times-circle"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="custom-card">
                <div class="custom-card-header">
                    <i class="fas fa-graduation-cap text-primary me-2"></i>Ma Classe & Filière
                </div>
                <div class="custom-card-body">
                    <h5 class="fw-bold mb-3"><?= htmlspecialchars($classDetails['filiere_name']) ?> (<?= htmlspecialchars($classDetails['class_name']) ?>)</h5>
                    <p class="text-muted mb-4"><i class="fas fa-user-tie me-2"></i>Coordonnateur: M. <?= htmlspecialchars($classDetails['coord_nom'] . ' ' . $classDetails['coord_prenom']) ?></p>
                    <a href="absences.php" class="btn btn-primary rounded-pill px-5 py-3 fw-semibold">
                        <i class="fas fa-eye me-2"></i>Consulter ma fiche détaillée
                    </a>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="custom-card">
                <div class="custom-card-header">
                    <i class="fas fa-bolt text-warning me-2"></i>Actions Rapides
                </div>
                <div class="custom-card-body d-grid gap-3">
                    <a href="permissions.php" class="btn btn-outline-primary rounded-pill py-3 fw-semibold">
                        <i class="fas fa-file-signature me-2"></i>Demander Permission
                    </a>
                    <a href="reclamations.php" class="btn btn-outline-warning rounded-pill py-3 fw-semibold">
                        <i class="fas fa-exclamation-triangle me-2"></i>Faire une Réclamation
                    </a>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
