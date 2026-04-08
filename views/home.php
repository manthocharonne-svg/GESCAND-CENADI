<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/icons.php';

if (isLoggedIn()) {
    $role = getCurrentUserRole();
    redirect(BASE_URL . "/views/$role/dashboard.php");
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accueil - Gestion des Stages | Plateforme pro</title>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/custom.css">
</head>
<body class="role-guest">
    <nav class="top-bar" style="position: fixed; width: 100%; z-index: 1000;">
        <div class="main-container flex justify-between items-center">
        <div class="sidebar-logo">
                <div class="logo-placeholder"><img src="<?= ASSETS_URL ?>/images/stage.png" alt="" style="height: 100px; width: 200px; margin-top: 32px;"></div>
                <span style="margin-left: -90px; font-size: 1.3rem; font-weight: 700; color: green">GESCAND </span>
                <img src="<?= ASSETS_URL ?>/images/cenadi.png" alt="" style="height: 120px; width: 200px; margin-top: -8px; margin-left: 210px "></div>
                <img src="<?= ASSETS_URL ?>/images/embleme.png" alt="" style="height: 80px; width: 180px; margin-top: -20px; margin-right: 200px"></div>
            </div>
            <div class="flex gap-4">
                <a href="<?= BASE_URL ?>/views/auth/login.php" class="btn btn-secondary btn-sm">Connexion</a>
                <a href="<?= BASE_URL ?>/views/auth/register.php" class="btn btn-primary btn-sm">Inscription Étudiant</a>
            </div>
        </div>
    </nav>

    <main style="padding-top: var(--header-height);">
        <section class="hero-section">
            <div class="main-container">
                <div class="grid grid-cols-2 items-center gap-12 animate-fade-in">
                    <div>
                        <span class="hero-badge">Uniquement reservé au CENADI-Douala</span>
                        <h1 class="hero-title">La bonne gestion, la bonne<span class="text-primary"> décision</span></h1>
                        <p class="hero-description"> 
                            La plateforme centralisée pour les étudiants en quête d'opportunités au sein de notre entreprise.
                        </p>
                        <div class="flex gap-4 flex-wrap">
                            <a href="<?= BASE_URL ?>/views/auth/register.php" class="btn btn-primary btn-lg">Je suis étudiant</a>
                            <a href="<?= BASE_URL ?>/views/auth/login.php" class="btn btn-secondary btn-lg">Espace Recruteur</a>
                        </div>
                    </div>
                    <div class="hidden lg:block">
                        <div style="position: relative;">
                            <div style="position: absolute; top: -20px; left: -20px; width: 100%; height: 100%; background: var(--primary); border-radius: var(--radius-xl); opacity: 0.1; z-index: -1; margin-left: 70px;"></div>
                            <img src="<?= ASSETS_URL ?>/images/hero-internship.jpg" alt="Stage" style="border-radius: var(--radius-xl); box-shadow: var(--shadow-xl); width: 100%; object-fit: cover; height: 450px; border: 1px solid var(--gray-800); margin-left: 70px;">
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section style="padding: var(--space-16) 0;">
            <div class="main-container">
                <div class="text-center mb-12">
                    <h2 class="text-3xl font-bold">Pourquoi choisir notre plateforme ?</h2>
                    <p class="text-muted" style="max-width: 600px; margin: 0 auto;">Simplifiez votre recherche de stage avec nos outils dédiés.</p>
                </div>
                <div class="grid grid-cols-3 gap-6">
                    <div class="feature-card">
                        <div class="feature-icon">💼</div>
                        <h3 class="card-title mb-4">Offres Directes</h3>
                        <p class="text-muted">Accédez directement aux offres de stages de notre entreprise.</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">📄</div>
                        <h3 class="card-title mb-4">Candidatures Simplifiées</h3>
                        <p class="text-muted">Postulez en un clic avec votre profil complet, CV et lettre de motivation centralisés.</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">🔔</div>
                        <h3 class="card-title mb-4">Suivi en Temps Réel</h3>
                        <p class="text-muted">Recevez des notifications instantanées sur l'état de vos candidatures.</p>
                    </div>
                </div>
            </div>
        </section>

        <section style="padding: var(--space-16) 0; background-color: rgba(255,255,255,0.02);">
            <div class="main-container">
                <div class="card" style="background: linear-gradient(135deg, var(--bg-surface) 0%, var(--bg-app) 100%); border: 1px solid var(--gray-800); padding: var(--space-12); text-align: center;">
                    <h2 style="font-size: 2.5rem; margin-bottom: var(--space-6);">Prêt à commencer l'aventure ?</h2>
                    <p class="text-muted" style="font-size: 1.125rem; margin-bottom: var(--space-8); max-width: 600px; margin-left: auto; margin-right: auto;">
                        Rejoignez les nombreux étudiants qui nous font déjà confiance pour construire leur avenir professionnel.
                    </p>
                    <div class="flex justify-center gap-4">
                        <a href="<?= BASE_URL ?>/views/auth/register.php" class="btn btn-primary btn-lg">Créer un compte étudiant</a>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer style="padding: var(--space-12) 0; border-top: 1px solid var(--gray-800);">
        <div class="main-container flex justify-between items-center flex-wrap gap-6">
        <div class="sidebar-logo">
                <div class="logo-placeholder"><img src="<?= ASSETS_URL ?>/images/stage.png" alt="" style="height: 100px; width: 200px; margin-top: 32px;"></div>
                <span style="margin-left: -90px; color:green;">GESCAND</span>
            </div>
            <p class="text-muted text-sm mb-0">© 2026 CENADI. Tous droits réservés.</p>
            <div class="flex gap-6">
                <a href="#" class="text-muted text-sm">Mentions légales</a>
                <a href="#" class="text-muted text-sm">Confidentialité</a>
                <a href="#" class="text-muted text-sm">Contact</a>
            </div>
        </div>
    </footer>
</body>
</html>
