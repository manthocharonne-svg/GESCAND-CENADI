<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

if (isLoggedIn()) {
    $role = getCurrentUserRole();
    redirect(BASE_URL . "/views/$role/dashboard.php");
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Email : trim + lowercase seulement (pas de htmlspecialchars qui pourrait le modifier)
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $password = trim($_POST['password'] ?? '');
    
    if (empty($email) || empty($password)) {
        $error = "Veuillez remplir tous les champs.";
    } else {
        $user = authenticateUser($email, $password);
        
        if ($user) {
            loginUser($user);
            $redirectUrl = $_SESSION['redirect_after_login'] ?? BASE_URL . "/views/{$user['role']}/dashboard.php";
            unset($_SESSION['redirect_after_login']);
            redirect($redirectUrl);
        } else {
            $error = "Email ou mot de passe incorrect.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - Gestion des Stages | Plateforme Pro</title>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/custom.css">
    <style>
        body {
            background-color: var(--bg-app);
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
            background-image: radial-gradient(circle at 20% 20%, rgba(14, 165, 233, 0.05) 0%, transparent 40%),
                              radial-gradient(circle at 80% 80%, rgba(14, 165, 233, 0.05) 0%, transparent 40%);
        }
        .auth-wrapper {
            width: 100%;
            max-width: 440px;
            padding: var(--space-6);
        }
        .auth-card {
            background: var(--bg-surface);
            padding: var(--space-8);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-lg);
            border: 1px solid var(--gray-800);
        }
        @media (min-width: 640px) {
            .auth-card {
                padding: var(--space-10);
            }
        }
        .auth-logo {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--white);
            text-align: center;
            margin-bottom: var(--space-8);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: var(--space-3);
        }
        .test-accounts {
            margin-top: var(--space-8);
            padding: var(--space-6);
            background-color: rgba(255, 255, 255, 0.02);
            border-radius: var(--radius-lg);
            border: 1px dashed var(--gray-700);
        }
        .test-accounts-list {
            display: flex;
            flex-direction: column;
            gap: var(--space-4);
        }
        .test-account-item {
            display: flex;
            flex-direction: column;
            gap: var(--space-1);
        }
        .test-account-label {
            color: var(--text-muted);
            font-size: 0.65rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            font-weight: 700;
        }
        .test-account-value {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: var(--bg-app);
            padding: var(--space-2) var(--space-3);
            border-radius: var(--radius-md);
            border: 1px solid var(--gray-800);
        }
        code {
            color: var(--primary);
            font-size: 0.8rem;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        }
        .test-password {
            margin-top: var(--space-2);
            padding-top: var(--space-4);
            border-top: 1px solid var(--gray-800);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
    </style>
</head>
<body>
    <div class="auth-wrapper animate-fade-in">
        <div class="auth-card">
           
        <div class="auth-logo">
            <div class="logo-placeholder"><img src="<?= ASSETS_URL ?>/images/stage.png" alt="" style="height: 100px; width: 200px; margin-top: -5px; margin-left:-15px;"></div>
            <span style="margin-left: -180px; margin-top: 25px; color: green; font-size: 1.3rem">GESCAND</span>
            </div>
            <div class="text-center mb-8">
                <h1 class="text-2xl font-bold mb-2" style="margin-top:-40px;">Bon retour !</h1>
                <p class="text-muted">Connectez-vous pour accéder à votre espace.</p>
            </div>

            <form method="POST" action="">
                <?php if ($error): ?>
                    <div class="alert alert-danger mb-6">
                        <p class="mb-0 text-sm"><?= escape($error) ?></p>
                    </div>
                <?php endif; ?>

                <div class="form-group">
                    <label class="form-label">Adresse email</label>
                    <input type="email" name="email" required class="form-control" placeholder="nom@exemple.com" value="<?= escape($_POST['email'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <div class="flex justify-between items-center mb-2">
                        <label class="form-label mb-0">Mot de passe</label>
                        <a href="#" class="text-xs font-semibold text-primary">Oublié ?</a>
                    </div>
                    <input type="password" name="password" required class="form-control" placeholder="••••••••">
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg mt-6">
                    Se connecter
                </button>

                <div class="text-center mt-8">
                    <p class="text-sm text-muted">
                        Pas encore de compte ? 
                        <a href="register.php" class="font-bold text-primary">Créer un compte</a>
                    </p>
                </div>
            </form>

            <div class="test-accounts">
                <h4 class="text-xs font-bold uppercase tracking-wider text-muted mb-4 text-center">Compte de démonstration</h4>
                <div class="test-accounts-list">
                    <div class="test-account-item">
                        <span class="test-account-label">👨‍🎓 Étudiant</span>
                        <div class="test-account-value">
                            <code>jean@univ.cm</code>
                        </div>
                    </div>
                    <div class="test-password">
                        <span class="text-xs text-muted font-bold uppercase tracking-wider">Mot de passe</span>
                        <span class="text-sm text-white font-bold">password123</span>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="text-center mt-8">
            <a href="<?= BASE_URL ?>/views/home.php" class="text-sm text-muted hover:text-primary flex items-center justify-center gap-2">
                <span>←</span> Retour à l'accueil
            </a>
        </div>
    </div>
</body>
</html>
