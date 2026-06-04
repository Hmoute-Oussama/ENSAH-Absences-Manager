<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/utils.php';

require_role(['admin']);

$filieres = $pdo->query("SELECT f.*, t.nom_fr as coord_nom, t.prenom_fr as coord_prenom 
                         FROM filieres f 
                         LEFT JOIN teachers t ON f.coordinator_id = t.id 
                         ORDER BY f.title ASC")->fetchAll();

include __DIR__ . '/includes/header.php';

// Couleurs pour chaque filière
$filiereColors = [
    1 => ['primary' => '#6366f1', 'light' => '#e0e7ff'], // CP
    2 => ['primary' => '#3b82f6', 'light' => '#dbeafe'], // GI
    3 => ['primary' => '#10b981', 'light' => '#d1fae5'], // GC
    4 => ['primary' => '#f59e0b', 'light' => '#fef3c7'], // GEER
    5 => ['primary' => '#06b6d4', 'light' => '#cffafe'], // GEE
    6 => ['primary' => '#8b5cf6', 'light' => '#ede9fe'], // GM
    7 => ['primary' => '#ec4899', 'light' => '#fce7f3'], // ID
    8 => ['primary' => '#14b8a6', 'light' => '#ccfbf1'], // TDIA
];
?>
<div class="container-fluid">
    <div class="page-header">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
            <div>
                <h1 class="page-title text-gradient">Structure Pédagogique</h1>
                <p class="page-subtitle mb-0">Filières, niveaux, modules et éléments de module</p>
            </div>
            <button class="btn btn-primary rounded-pill px-4 fw-semibold">
                <i class="fas fa-plus me-2"></i>Ajouter une filière
            </button>
        </div>
    </div>

    <div class="row g-4">
        <?php foreach($filieres as $f): 
            $colors = $filiereColors[$f['id']] ?? ['primary' => '#3b82f6', 'light' => '#dbeafe'];
        ?>
            <div class="col-lg-6">
                <div class="custom-card">
                    <!-- Header Filière -->
                    <div class="custom-card-header d-flex justify-content-between align-items-center border-0" 
                         style="background: linear-gradient(135deg, <?= $colors['primary'] ?>dd 0%, <?= $colors['primary'] ?> 100%); color: white;">
                        <div class="d-flex align-items-center gap-3">
                            <div class="p-2 rounded-circle" style="background: rgba(255,255,255,0.2);">
                                <i class="fas fa-graduation-cap" style="font-size: 1.5rem;"></i>
                            </div>
                            <div>
                                <h5 class="mb-0 fw-bold"><?= htmlspecialchars($f['title']) ?></h5>
                                <small class="opacity-75"><?= htmlspecialchars($f['alias']) ?></small>
                            </div>
                        </div>
                        <?php if ($f['coord_nom']): ?>
                            <div class="d-flex align-items-center gap-2">
                                <i class="fas fa-user-tie"></i>
                                <div class="text-end">
                                    <div class="fw-semibold"><?= htmlspecialchars($f['coord_prenom']) ?> <?= htmlspecialchars($f['coord_nom']) ?></div>
                                    <small class="opacity-75">Coordonnateur</small>
                                </div>
                            </div>
                        <?php else: ?>
                            <button class="btn btn-sm btn-light text-primary rounded-pill px-3">
                                <i class="fas fa-plus me-1"></i>Attribuer coord.
                            </button>
                        <?php endif; ?>
                    </div>

                    <!-- Niveaux Accordion -->
                    <div class="accordion accordion-flush" id="accordion-<?= $f['id'] ?>">
                        <?php
                        $stmtLevels = $pdo->prepare("SELECT * FROM levels WHERE filiere_id = ? ORDER BY id");
                        $stmtLevels->execute([$f['id']]);
                        while($l = $stmtLevels->fetch()):
                        ?>
                            <div class="accordion-item border-0 border-bottom border-light">
                                <h2 class="accordion-header" id="heading-<?= $f['id'] ?>-<?= $l['id'] ?>">
                                    <button class="accordion-button collapsed fw-semibold" type="button" 
                                            data-bs-toggle="collapse" 
                                            data-bs-target="#collapse-<?= $f['id'] ?>-<?= $l['id'] ?>"
                                            style="background: <?= $colors['light'] ?>55;">
                                        <div class="d-flex justify-content-between align-items-center w-100">
                                            <span>
                                                <i class="fas fa-layer-group me-2" style="color: <?= $colors['primary'] ?>;"></i>
                                                <?= htmlspecialchars($l['title']) ?>
                                            </span>
                                            <span class="badge text-dark me-2" style="background: <?= $colors['light'] ?>;">
                                                <?php 
                                                    $stmtModulesCount = $pdo->prepare("SELECT COUNT(*) FROM modules WHERE level_id = ?");
                                                    $stmtModulesCount->execute([$l['id']]);
                                                    echo $stmtModulesCount->fetchColumn() . " modules";
                                                ?>
                                            </span>
                                        </div>
                                    </button>
                                </h2>
                                <div id="collapse-<?= $f['id'] ?>-<?= $l['id'] ?>" 
                                     class="accordion-collapse collapse"
                                     data-bs-parent="#accordion-<?= $f['id'] ?>">
                                    <div class="accordion-body px-4">
                                        <!-- Modules -->
                                        <?php
                                        $stmtModules = $pdo->prepare("SELECT * FROM modules WHERE level_id = ? ORDER BY id");
                                        $stmtModules->execute([$l['id']]);
                                        if ($stmtModules->rowCount() > 0):
                                        ?>
                                            <div class="mb-3">
                                                <h6 class="fw-semibold text-muted mb-3">
                                                    <i class="fas fa-book me-2" style="color: <?= $colors['primary'] ?>;"></i>
                                                    Modules
                                                </h6>
                                                <?php while($m = $stmtModules->fetch()): ?>
                                                    <div class="mb-3">
                                                        <div class="d-flex align-items-center justify-content-between mb-2">
                                                            <div class="fw-semibold" style="color: <?= $colors['primary'] ?>;">
                                                                <?= htmlspecialchars($m['code']) ?> - <?= htmlspecialchars($m['title']) ?>
                                                            </div>
                                                            <small class="text-muted">
                                                                <?php 
                                                                    $stmtElementsCount = $pdo->prepare("SELECT COUNT(*) FROM elements WHERE module_id = ?");
                                                                    $stmtElementsCount->execute([$m['id']]);
                                                                    echo $stmtElementsCount->fetchColumn() . " éléments";
                                                                ?>
                                                            </small>
                                                        </div>
                                                        <!-- Éléments de Module -->
                                                        <?php
                                                        $stmtElements = $pdo->prepare("SELECT * FROM elements WHERE module_id = ? ORDER BY id");
                                                        $stmtElements->execute([$m['id']]);
                                                        if ($stmtElements->rowCount() > 0):
                                                        ?>
                                                            <div class="ps-3 border-start mb-2" style="border-color: <?= $colors['primary'] ?>;">
                                                                <?php while($e = $stmtElements->fetch()): ?>
                                                                    <div class="mb-1">
                                                                        <span class="fw-medium"><?= htmlspecialchars($e['code']) ?></span>
                                                                        <span class="text-muted"> - <?= htmlspecialchars($e['title']) ?></span>
                                                                    </div>
                                                                <?php endwhile; ?>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endwhile; ?>
                                            </div>
                                        <?php else: ?>
                                            <div class="text-center text-muted py-3">
                                                <i class="fas fa-book-open fa-2x mb-2 opacity-50"></i>
                                                <p class="mb-0">Aucun module pour ce niveau</p>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
