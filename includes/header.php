<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/utils.php';

$userRole = $_SESSION['user_role'] ?? null;
$fullName = $_SESSION['user_name'] ?? 'Utilisateur';
$activePage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ENSAH - Portail d'absences</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="<?= isset($_COOKIE['dark_mode']) && $_COOKIE['dark_mode'] === '1' ? 'dark-mode' : '' ?>">
    <div class="main-wrapper">
        <aside class="sidebar">
            <div class="sidebar-brand">
                <img src="https://info.cype.com/wp-content/uploads/2025/07/ENSAH-Morocco-1024x834.png" alt="Logo ENSAH" style="width: 45px; height: auto; filter: brightness(0) invert(1);">
                <div class="d-flex flex-column">
                    <span class="lh-1 fw-bold">ENSAH</span>
                    <span class="text-white-50" style="font-size: 0.7rem; letter-spacing: 0.05em;">Portail d'absences</span>
                </div>
            </div>
            <nav class="sidebar-nav">
                <ul class="list-unstyled mb-0">
                    <li><a href="dashboard.php" class="sidebar-link <?= $activePage == 'dashboard.php' ? 'active' : '' ?>"><i class="fas fa-chart-pie"></i><span>Tableau de Bord</span></a></li>
                    
                    <?php if ($userRole === 'teacher'): ?>
                        <li><a href="rollcall.php" class="sidebar-link <?= $activePage == 'rollcall.php' ? 'active' : '' ?>"><i class="fas fa-clipboard-list"></i><span>Faire l'Appel</span></a></li>
                    <?php endif; ?>
                    
                    <li><a href="absences.php" class="sidebar-link <?= $activePage == 'absences.php' ? 'active' : '' ?>"><i class="fas fa-history"></i><span><?= $userRole === 'student' ? 'Mes Absences' : 'Gestion Absences' ?></span></a></li>
                    
                    <li><a href="permissions.php" class="sidebar-link <?= $activePage == 'permissions.php' ? 'active' : '' ?>"><i class="fas fa-file-signature"></i><span>Permissions</span></a></li>
                    
                    <li><a href="reclamations.php" class="sidebar-link <?= $activePage == 'reclamations.php' ? 'active' : '' ?>"><i class="fas fa-exclamation-circle"></i><span>Réclamations</span></a></li>
                    
                    <?php if ($userRole === 'admin'): ?>
                        <li class="mt-4 mb-2">
                            <small class="text-white-50 text-uppercase px-4" style="font-size: 0.7rem; letter-spacing: 0.1em;">Administration</small>
                        </li>
                        <li><a href="students.php" class="sidebar-link <?= $activePage == 'students.php' ? 'active' : '' ?>"><i class="fas fa-users"></i><span>Étudiants</span></a></li>
                        <li><a href="teachers.php" class="sidebar-link <?= $activePage == 'teachers.php' ? 'active' : '' ?>"><i class="fas fa-user-tie"></i><span>Enseignants</span></a></li>
                        <li><a href="pedagogy.php" class="sidebar-link <?= $activePage == 'pedagogy.php' ? 'active' : '' ?>"><i class="fas fa-book"></i><span>Structure Pédagogique</span></a></li>
                        <li><a href="accounts.php" class="sidebar-link <?= $activePage == 'accounts.php' ? 'active' : '' ?>"><i class="fas fa-user-shield"></i><span>Comptes Utilisateurs</span></a></li>
                        <li><a href="settings.php" class="sidebar-link <?= $activePage == 'settings.php' ? 'active' : '' ?>"><i class="fas fa-cog"></i><span>Paramètres</span></a></li>
                    <?php endif; ?>
                    
                    <li class="mt-4 mb-2">
                        <small class="text-white-50 text-uppercase px-4" style="font-size: 0.7rem; letter-spacing: 0.1em;">Compte</small>
                    </li>
                    <li><a href="profile.php" class="sidebar-link <?= $activePage == 'profile.php' ? 'active' : '' ?>"><i class="fas fa-user"></i><span>Mon Profil</span></a></li>
                </ul>
            </nav>
            <div class="sidebar-user">
                <?php
                $photoUrl = 'uploads/photos/' . ($_SESSION['user_photo'] ?? '');
                if (empty($_SESSION['user_photo']) || !file_exists(__DIR__ . '/../' . $photoUrl)) {
                    $photoUrl = 'https://ui-avatars.com/api/?name=' . urlencode($fullName) . '&background=3b82f6&color=fff';
                }
                ?>
                <img src="<?= $photoUrl ?>" class="sidebar-user-avatar">
                <div class="sidebar-user-info">
                    <div class="sidebar-user-name text-truncate" style="max-width: 140px;"><?= htmlspecialchars($fullName) ?></div>
                    <div class="sidebar-user-role"><?= ucfirst($userRole) ?></div>
                </div>
            </div>
        </aside>
        <div class="content-wrapper">
            <header class="top-bar">
                <div class="d-flex align-items-center">
                    <button class="btn btn-link d-lg-none text-secondary" id="sidebarToggle"><i class="fas fa-bars"></i></button>
                    <h5 class="m-0 fw-bold text-gradient ms-2">ENSAH</h5>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <button class="btn btn-link text-secondary" id="darkModeToggle"><i class="fas fa-moon"></i></button>
                    <a href="logout.php" class="btn btn-outline-danger btn-sm rounded-pill px-4 fw-semibold">
                        <i class="fas fa-sign-out-alt me-2"></i>Déconnexion
                    </a>
                </div>
            </header>
            <main class="content-body">
