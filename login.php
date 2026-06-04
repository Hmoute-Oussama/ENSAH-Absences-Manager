<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';
    $captcha = $_POST['captcha'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!verify_csrf_token($csrf_token)) {
        $error = "Jeton de sécurité invalide. Veuillez réessayer.";
    } elseif (empty($captcha) || empty($_SESSION['captcha_code']) || strcasecmp($captcha, $_SESSION['captcha_code']) !== 0) {
        $error = "Code de sécurité (CAPTCHA) incorrect.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE login = ?");
        $stmt->execute([$login]);
        $user = $stmt->fetch();

        if ($user) {
            if (!empty($user['locked_until']) && strtotime($user['locked_until']) > time()) {
                $error = "Compte temporairement verrouillé. Veuillez réessayer plus tard.";
            } elseif (password_verify($password, $user['password_hash'])) {
                // Successful login
                $stmtReset = $pdo->prepare("UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE id = ?");
                $stmtReset->execute([$user['id']]);
                
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['ref_id'] = $user['ref_id'];
                
                if ($user['role'] === 'admin') {
                    $_SESSION['user_name'] = ($user['full_name'] ?? '') ?: 'Admin';
                    $_SESSION['user_photo'] = $user['photo_path'] ?? '';
                } elseif ($user['role'] === 'teacher') {
                    $stmtT = $pdo->prepare("SELECT nom_fr, prenom_fr, photo_path FROM teachers WHERE id = ?");
                    $stmtT->execute([$user['ref_id']]);
                    $t = $stmtT->fetch();
                    $_SESSION['user_name'] = ($t['prenom_fr'] ?? '') . ' ' . ($t['nom_fr'] ?? '');
                    $_SESSION['user_photo'] = $t['photo_path'] ?? '';
                } else {
                    $stmtS = $pdo->prepare("SELECT nom_fr, prenom_fr, photo_path FROM students WHERE id = ?");
                    $stmtS->execute([$user['ref_id']]);
                    $s = $stmtS->fetch();
                    $_SESSION['user_name'] = ($s['prenom_fr'] ?? '') . ' ' . ($s['nom_fr'] ?? '');
                    $_SESSION['user_photo'] = $s['photo_path'] ?? '';
                }

                header("Location: dashboard.php");
                exit();
            } else {
                $attempts = $user['failed_attempts'] + 1;
                $locked_until = null;
                if ($attempts >= 5) {
                    $locked_until = date('Y-m-d H:i:s', strtotime('+15 minutes'));
                }
                $stmtUpdate = $pdo->prepare("UPDATE users SET failed_attempts = ?, locked_until = ? WHERE id = ?");
                $stmtUpdate->execute([$attempts, $locked_until, $user['id']]);
                $error = "Identifiants incorrects.";
            }
        } else {
            $error = "Identifiants incorrects.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - ENSAH</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        body { background: var(--bg-app); display: flex; align-items: center; justify-content: center; min-height: 100vh; }
        .login-card { width: 100%; max-width: 400px; padding: 40px; }
    </style>
</head>
<body>
    <div class="custom-card login-card">
        <div class="text-center mb-4">
            <img src="https://info.cype.com/wp-content/uploads/2025/07/ENSAH-Morocco-1024x834.png" style="width: 80px;" alt="Logo">
            <h3 class="fw-bold mt-3 text-gradient">ENSAH</h3>
            <p class="text-muted">Portail de Gestion des Absences</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>

        <form method="POST">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label">Identifiant</label>
                <input type="text" name="login" class="form-control" required autofocus>
            </div>
            <div class="mb-4">
                <label class="form-label">Mot de passe</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <div class="mb-4">
                <label class="form-label">Code de sécurité</label>
                <div class="d-flex gap-2">
                    <div class="border rounded p-2 bg-light fw-bold text-center" style="min-width: 120px; cursor: pointer; user-select: none;" id="captchaText" onclick="refreshCaptcha()"></div>
                    <input type="text" name="captcha" class="form-control" placeholder="Code" required>
                </div>
            </div>
            <script>
                function refreshCaptcha() {
                    fetch('captcha.php?' + Math.random())
                        .then(response => response.text())
                        .then(text => {
                            document.getElementById('captchaText').textContent = text;
                        });
                }
                refreshCaptcha();
            </script>
            <button type="submit" class="btn btn-primary w-100 py-3 fw-bold rounded-pill">Se connecter</button>
        </form>
    </div>
</body>
</html>