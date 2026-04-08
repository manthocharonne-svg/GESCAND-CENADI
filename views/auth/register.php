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
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Inscription réservée aux étudiants uniquement
    // Le compte recruteur CENADI est unique et créé par l'admin
    $role      = ROLE_STUDENT;
    $email     = sanitizeInput($_POST['email'] ?? '');
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';
    $firstName = sanitizeInput($_POST['first_name'] ?? '');
    $lastName  = sanitizeInput($_POST['last_name'] ?? '');
    $phone     = sanitizeInput($_POST['phone'] ?? '');

    if (empty($email) || empty($password) || empty($firstName) || empty($lastName)) {
        $error = "Veuillez remplir tous les champs obligatoires.";
    } elseif (!validateEmail($email)) {
        $error = "L'adresse email n'est pas valide.";
    } elseif (emailExists($email)) {
        $error = "Cette adresse email est déjà utilisée.";
    } elseif (!validatePassword($password)) {
        $error = "Le mot de passe doit contenir au moins 8 caractères.";
    } elseif ($password !== $confirm) {
        $error = "Les mots de passe ne correspondent pas.";
    } else {
        $userId = registerUser([
            'email'          => $email,
            'password'       => $password,
            'role'           => $role,
            'first_name'     => $firstName,
            'last_name'      => $lastName,
            'phone'          => $phone,
            'university'     => sanitizeInput($_POST['university'] ?? ''),
            'field_of_study' => sanitizeInput($_POST['field_of_study'] ?? ''),
            'academic_level' => sanitizeInput($_POST['academic_level'] ?? 'BTS1'),
        ]);

        if ($userId) {
            $success = "Inscription réussie ! Vous pouvez maintenant vous connecter.";
        } else {
            $error = "Une erreur est survenue. Veuillez réessayer.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription Étudiant — CENADI</title>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/custom.css">
    <script>
        (function(){ var t = localStorage.getItem('theme')||'dark'; document.documentElement.setAttribute('data-theme',t); })();
    </script>
    <style>
        body {
            background: var(--bg-app);
            min-height: 100vh;
            padding: 2rem 1rem;
        }
        .register-wrap {
            max-width: 680px;
            width: 100%;
            margin: 0 auto;
        }
        .register-card {
            background: var(--bg-surface);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-lg);
            padding: 2rem;
            border: 1px solid var(--gray-800);
        }
        @media(min-width:640px){ .register-card{ padding:3rem; } }
        .form-grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        @media(max-width:600px){ .form-grid-2{ grid-template-columns:1fr; } }
        .section-title {
            font-size: .95rem; font-weight: 600; color: var(--white);
            margin: 1.75rem 0 .875rem;
            padding-bottom: .5rem;
            border-bottom: 1px solid var(--gray-800);
            display: flex; align-items: center; gap: .5rem;
        }
        .cenadi-notice {
            background: var(--primary-light);
            border: 1px solid var(--primary-border);
            border-radius: var(--radius-md);
            padding: var(--space-4);
            margin-bottom: var(--space-6);
            display: flex;
            align-items: flex-start;
            gap: var(--space-3);
        }
    </style>
</head>
<body>
<div class="register-wrap animate-fade-in">

    <!-- En-tête CENADI -->
    <div style="text-align:center;margin-bottom:2rem;">
        <div style="width:52px;height:52px;background:var(--primary);border-radius:12px;display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;">
            <svg width="28" height="28" viewBox="0 0 34 34" fill="none">
                <path d="M17 6L7 11v12l10 5 10-5V11L17 6z" fill="white" opacity="0.3"/>
                <path d="M17 6L7 11l10 5 10-5-10-5z" fill="white"/>
                <path d="M7 11v12l10 5V16L7 11z" fill="white" opacity="0.7"/>
                <path d="M27 11v12l-10 5V16l10-5z" fill="white" opacity="0.9"/>
            </svg>
        </div>
        <h1 style="font-size:1.5rem;margin:0 0 .25rem;">Inscription Étudiant</h1>
        <p style="color:var(--text-muted);font-size:.9rem;margin:0;">Plateforme CENADI — GESCAND</p>
    </div>

    <div class="register-card">
        <!-- Notice CENADI -->
        <div class="cenadi-notice">
            <span style="font-size:1.2rem;">ℹ️</span>
            <div>
                <div style="font-size:.85rem;font-weight:600;color:var(--primary);margin-bottom:.2rem;">Accès étudiant uniquement</div>
                <div style="font-size:.8rem;color:var(--text-muted);">
                    Cette page est réservée aux étudiants. Le compte recruteur CENADI est unique et géré par l'administrateur.
                    Si vous êtes recruteur, contactez votre administrateur.
                </div>
            </div>
        </div>

        <form method="POST" action="" novalidate>

            <?php if ($error): ?>
            <div class="alert alert-danger mb-6">
                <span>⚠️</span>
                <p class="mb-0 text-sm"><?= escape($error) ?></p>
            </div>
            <?php endif; ?>

            <?php if ($success): ?>
            <div class="alert alert-success mb-6">
                <span>✅</span>
                <p class="mb-0 text-sm"><?= escape($success) ?> <a href="login.php" class="font-bold text-primary">Se connecter →</a></p>
            </div>
            <?php endif; ?>

            <div class="section-title">👤 Informations personnelles</div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label class="form-label">Prénom *</label>
                    <input type="text" name="first_name" required class="form-control"
                           placeholder="Votre prénom"
                           value="<?= escape($_POST['first_name'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Nom *</label>
                    <input type="text" name="last_name" required class="form-control"
                           placeholder="Votre nom"
                           value="<?= escape($_POST['last_name'] ?? '') ?>">
                </div>
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label class="form-label">Email *</label>
                    <input type="email" name="email" required class="form-control"
                           placeholder="votre@email.com"
                           value="<?= escape($_POST['email'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Téléphone</label>
                    <input type="tel" name="phone" class="form-control"
                           placeholder="+237 6XX XXX XXX"
                           value="<?= escape($_POST['phone'] ?? '') ?>">
                </div>
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label class="form-label">Mot de passe *</label>
                    <input type="password" name="password" required class="form-control" placeholder="Min. 8 caractères">
                </div>
                <div class="form-group">
                    <label class="form-label">Confirmer *</label>
                    <input type="password" name="confirm_password" required class="form-control" placeholder="Répétez le mot de passe">
                </div>
            </div>

            <div class="section-title">🎓 Informations académiques</div>

            <div class="form-group">
                <label class="form-label">Université / École</label>
                <input type="text" name="university" class="form-control"
                       placeholder="Nom de votre établissement"
                       value="<?= escape($_POST['university'] ?? '') ?>">
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label class="form-label">Filière</label>
                    <input type="text" name="field_of_study" class="form-control"
                           placeholder="Ex : Génie Logiciel"
                           value="<?= escape($_POST['field_of_study'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Niveau</label>
                    <select name="academic_level" class="form-control">
                        <?php foreach (ACADEMIC_LEVELS as $k => $v): ?>
                        <option value="<?= $k ?>" <?= ($_POST['academic_level'] ?? 'BTS1') === $k ? 'selected' : '' ?>><?= $v ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div style="display:flex;flex-direction:column;gap:1rem;align-items:center;margin-top:2rem;padding-top:2rem;border-top:1px solid var(--gray-800);">
                <button type="submit" class="btn btn-primary btn-lg" style="width:100%;max-width:320px;">
                    Créer mon compte étudiant
                </button>
                <p class="text-sm text-muted">
                    Déjà inscrit ? <a href="login.php" class="text-primary font-bold">Se connecter</a>
                </p>
            </div>

        </form>
    </div>

    <div style="text-align:center;margin-top:1.5rem;font-size:.75rem;color:var(--text-muted);">
        &copy; <?= date('Y') ?> CENADI — Plateforme GESCAND
    </div>
</div>
</body>
</html>
