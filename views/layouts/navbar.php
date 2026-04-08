<?php
require_once __DIR__ . '/../../includes/icons.php';

$currentRole = getCurrentUserRole();
$currentUser = getCurrentUserName();
$currentPage = basename($_SERVER['PHP_SELF']);

// Compte des notifications non lues
$unreadNotifCount = 0;
if (isLoggedIn()) {
    try {
        $db = getDB();
        $stmtN = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND is_read = 0");
        $stmtN->execute(['uid' => getCurrentUserId()]);
        $unreadNotifCount = (int)$stmtN->fetchColumn();
    } catch (Exception $e) {
        $unreadNotifCount = 0;
    }
}

// Compte candidatures en attente (étudiant) ou nouvelles candidatures (recruteur)
$pendingCount = 0;
if (isLoggedIn()) {
    try {
        $db = getDB();
        if ($currentRole === ROLE_STUDENT) {
            $stmtP = $db->prepare("SELECT COUNT(*) FROM applications WHERE student_id = :uid AND status = 'in_progress'");
            $stmtP->execute(['uid' => getCurrentUserId()]);
            $pendingCount = (int)$stmtP->fetchColumn();
        } elseif ($currentRole === ROLE_RECRUITER) {
            $stmtP = $db->prepare("
                SELECT COUNT(*) FROM applications a
                JOIN offers o ON a.offer_id = o.id
                WHERE o.recruiter_id = :uid AND a.status = 'received'
            ");
            $stmtP->execute(['uid' => getCurrentUserId()]);
            $pendingCount = (int)$stmtP->fetchColumn();
        }
    } catch (Exception $e) {
        $pendingCount = 0;
    }
}

// Logo entreprise recruteur
$companyLogo = null;
if ($currentRole === ROLE_RECRUITER) {
    try {
        $db = getDB();
        $stmtL = $db->prepare("SELECT logo_path FROM recruiter_profiles WHERE user_id = :user_id");
        $stmtL->execute(['user_id' => getCurrentUserId()]);
        $companyLogo = $stmtL->fetchColumn();
    } catch (Exception $e) {}
}
?>

<!-- Sidebar CENADI -->
<aside class="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-logo" style="margin-top: -45px;">
            <!-- Logo CENADI -->
            <div class="logo-placeholder"><img src="<?= ASSETS_URL ?>/images/stage.png" alt="" style="height: 100px; width: 250px; margin-top: 10px; margin-right: -60px;"></div>  
            <span style="margin-left: -60px"> GESCAND-CENADI</span>
        </div>
    </div>

    <nav class="sidebar-nav">
        <?php if ($currentRole === ROLE_STUDENT): ?>

            <div class="sidebar-section-label">Étudiant</div>

            <a href="<?= BASE_URL ?>/views/student/dashboard.php"
               class="sidebar-link <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
                <?= icon('dashboard', 'icon-sm') ?>
                <span>Tableau de bord</span>
            </a>

            <a href="<?= BASE_URL ?>/views/student/offers.php"
               class="sidebar-link <?= $currentPage === 'offers.php' ? 'active' : '' ?>">
                <?= icon('briefcase', 'icon-sm') ?>
                <span>Offres de stage</span>
            </a>

            <a href="<?= BASE_URL ?>/views/student/applications.php"
               class="sidebar-link <?= $currentPage === 'applications.php' ? 'active' : '' ?>">
                <?= icon('file-text', 'icon-sm') ?>
                <span>Mes candidatures</span>
                <?php if ($pendingCount > 0): ?>
                    <span class="notif-badge"><?= $pendingCount ?></span>
                <?php endif; ?>
            </a>

            <a href="<?= BASE_URL ?>/views/student/profile.php"
               class="sidebar-link <?= $currentPage === 'profile.php' ? 'active' : '' ?>">
                <?= icon('user', 'icon-sm') ?>
                <span>Mon profil</span>
            </a>

            <div class="sidebar-section-label" style="margin-top:var(--space-4);">Alertes</div>

            <a href="<?= BASE_URL ?>/views/student/dashboard.php#notifications"
               class="sidebar-link">
                <?= icon('bell', 'icon-sm') ?>
                <span>Notifications</span>
                <?php if ($unreadNotifCount > 0): ?>
                    <span class="notif-badge"><?= $unreadNotifCount ?></span>
                <?php endif; ?>
            </a>

        <?php elseif ($currentRole === ROLE_RECRUITER): ?>

            <div class="sidebar-section-label">CENADI — Recruteur</div>

            <a href="<?= BASE_URL ?>/views/recruiter/dashboard.php"
               class="sidebar-link <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
                <?= icon('dashboard', 'icon-sm') ?>
                <span>Tableau de bord</span>
            </a>

            <a href="<?= BASE_URL ?>/views/recruiter/offers.php"
               class="sidebar-link <?= $currentPage === 'offers.php' ? 'active' : '' ?>">
                <?= icon('briefcase', 'icon-sm') ?>
                <span>Mes offres</span>
            </a>

            <a href="<?= BASE_URL ?>/views/recruiter/applications.php"
               class="sidebar-link <?= $currentPage === 'applications.php' ? 'active' : '' ?>">
                <?= icon('clipboard', 'icon-sm') ?>
                <span>Candidatures</span>
                <?php if ($pendingCount > 0): ?>
                    <span class="notif-badge"><?= $pendingCount ?></span>
                <?php endif; ?>
            </a>

            <a href="<?= BASE_URL ?>/views/recruiter/profile.php"
               class="sidebar-link <?= $currentPage === 'profile.php' ? 'active' : '' ?>">
                <?= icon('building', 'icon-sm') ?>
                <span>Profil CENADI</span>
            </a>

            <div class="sidebar-section-label" style="margin-top:var(--space-4);">Alertes</div>

            <a href="<?= BASE_URL ?>/views/recruiter/dashboard.php#notifications"
               class="sidebar-link">
                <?= icon('bell', 'icon-sm') ?>
                <span>Notifications</span>
                <?php if ($unreadNotifCount > 0): ?>
                    <span class="notif-badge"><?= $unreadNotifCount ?></span>
                <?php endif; ?>
            </a>

        <?php elseif ($currentRole === ROLE_ADMIN): ?>

            <div class="sidebar-section-label">Administration</div>

            <a href="<?= BASE_URL ?>/views/admin/dashboard.php"
               class="sidebar-link <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
                <?= icon('grid', 'icon-sm') ?>
                <span>Vue d'ensemble</span>
            </a>

            <a href="<?= BASE_URL ?>/views/admin/users.php"
               class="sidebar-link <?= $currentPage === 'users.php' ? 'active' : '' ?>">
                <?= icon('users', 'icon-sm') ?>
                <span>Utilisateurs</span>
            </a>

            <a href="<?= BASE_URL ?>/views/admin/statistics.php"
               class="sidebar-link <?= $currentPage === 'statistics.php' ? 'active' : '' ?>">
                <?= icon('bar-chart-2', 'icon-sm') ?>
                <span>Statistiques</span>
            </a>

        <?php endif; ?>
    </nav>

    <div class="sidebar-footer">
        <?php if ($currentRole !== ROLE_ADMIN): ?>
        <div style="padding:.5rem var(--space-4) var(--space-3);font-size:.7rem;color:var(--text-muted);text-align:center;border-bottom:1px solid var(--sidebar-border);margin-bottom:var(--space-3);">
            Plateforme officielle CENADI
        </div>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/views/auth/logout.php" class="btn btn-danger btn-sm btn-block">
            <?= icon('log-out', 'icon-sm') ?> <span>Déconnexion</span>
        </a>
    </div>
</aside>

<!-- Main Content Wrapper -->
<div class="app-content">
    <!-- Top Bar -->
    <header class="top-bar">
        <div class="breadcrumb">
            <?= icon('chevron-right', 'icon-xs icon-muted') ?>
            <span class="breadcrumb-current"><?= $pageTitle ?? 'Dashboard' ?></span>
        </div>

        <div style="display:flex;align-items:center;gap:1rem;">
            <!-- Bouton thème — appelle window.toggleTheme depuis theme.js -->
            <button
                onclick="window.toggleTheme()"
                class="theme-toggle-btn"
                title="Changer le thème"
                aria-label="Basculer le mode sombre/clair">
                <span id="theme-icon-dark"><?= icon('moon', 'icon-sm') ?></span>
                <span id="theme-icon-light" style="display:none;"><?= icon('sun', 'icon-sm') ?></span>
            </button>

            <!-- Cloche notification -->
            <?php if ($unreadNotifCount > 0): ?>
            <div style="position:relative;">
                <button style="background:var(--bg-surface-light);border:1px solid var(--gray-700);border-radius:var(--radius-md);color:var(--text-muted);cursor:pointer;display:flex;align-items:center;justify-content:center;width:36px;height:36px;">
                    <?= icon('bell', 'icon-sm') ?>
                </button>
                <span style="position:absolute;top:-4px;right:-4px;background:var(--danger);color:#fff;font-size:.6rem;font-weight:700;border-radius:var(--radius-full);min-width:16px;height:16px;display:flex;align-items:center;justify-content:center;padding:0 3px;">
                    <?= $unreadNotifCount ?>
                </span>
            </div>
            <?php endif; ?>

            <!-- Logo entreprise (recruteurs) -->
            <?php if ($currentRole === ROLE_RECRUITER && !empty($companyLogo)): ?>
                <div style="width:32px;height:32px;background:var(--bg-surface);border-radius:var(--radius-sm);overflow:hidden;border:1px solid var(--bg-border);">
                    <img src="<?= UPLOADS_URL ?>/logos/<?= escape($companyLogo) ?>" alt="Logo CENADI" style="width:100%;height:100%;object-fit:contain;">
                </div>
            <?php endif; ?>

            <div style="text-align:right;">
                <div style="font-weight:600;font-size:.875rem;color:var(--text-main);line-height:1.2;">
                    <?= escape($currentUser) ?>
                </div>
                <div style="font-size:.7rem;color:var(--text-muted);text-transform:capitalize;">
                    <?php
                    $roleLabel = [
                        ROLE_STUDENT   => 'Étudiant',
                        ROLE_RECRUITER => 'Recruteur CENADI',
                        ROLE_ADMIN     => 'Administrateur',
                    ];
                    echo $roleLabel[$currentRole] ?? ucfirst($currentRole);
                    ?>
                </div>
            </div>
            <div class="avatar"><?= strtoupper(substr($currentUser, 0, 1)) ?></div>
        </div>
    </header>

    <!-- Main Container -->
    <main class="main-container animate-fade-in">

