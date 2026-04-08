<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/icons.php';

requireRole(ROLE_ADMIN);

$db = getDB();
$stats = [];
$stmt = $db->query("SELECT COUNT(*) as total FROM users"); $stats['total_users'] = $stmt->fetch()['total'];
$stmt = $db->query("SELECT COUNT(*) as total FROM users WHERE role = 'student'"); $stats['total_students'] = $stmt->fetch()['total'];
$stmt = $db->query("SELECT COUNT(*) as total FROM users WHERE role = 'recruiter'"); $stats['total_recruiters'] = $stmt->fetch()['total'];
$stmt = $db->query("SELECT COUNT(*) as total FROM offers"); $stats['total_offers'] = $stmt->fetch()['total'];
$stmt = $db->query("SELECT COUNT(*) as total FROM offers WHERE status = 'active'"); $stats['active_offers'] = $stmt->fetch()['total'];
$stmt = $db->query("SELECT COUNT(*) as total FROM applications"); $stats['total_applications'] = $stmt->fetch()['total'];
$stmt = $db->query("SELECT COUNT(*) as total FROM applications WHERE status = 'accepted'"); $stats['accepted_applications'] = $stmt->fetch()['total'];
$stmt = $db->query("SELECT COUNT(*) as total FROM applications WHERE status = 'received'"); $stats['pending_applications'] = $stmt->fetch()['total'];
$convRate = $stats['total_applications'] > 0 ? round(($stats['accepted_applications'] / $stats['total_applications']) * 100, 1) : 0;

$stmt = $db->query("
    SELECT u.*,
           CASE
               WHEN u.role = 'student' THEN sp.university
               WHEN u.role = 'recruiter' THEN rp.company_name
               ELSE NULL
           END as extra_info
    FROM users u
    LEFT JOIN student_profiles sp ON u.id = sp.user_id AND u.role = 'student'
    LEFT JOIN recruiter_profiles rp ON u.id = rp.user_id AND u.role = 'recruiter'
    WHERE u.role != 'admin'
    ORDER BY u.created_at DESC LIMIT 5
");
$recentUsers = $stmt->fetchAll();

$pageTitle = 'Tableau de bord';
include __DIR__ . '/../layouts/header.php';
include __DIR__ . '/../layouts/navbar.php';
?>

<style>
.grid-4 { display:grid; grid-template-columns:repeat(4,1fr); gap:var(--space-6); }
.grid-2 { display:grid; grid-template-columns:repeat(2,1fr); gap:var(--space-6); }
@media(max-width:1024px){.grid-4{grid-template-columns:repeat(2,1fr);}}
@media(max-width:768px){.grid-4,.grid-2{grid-template-columns:1fr;}}
</style>

<!-- En-tête page -->
<div style="display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:var(--space-8);flex-wrap:wrap;gap:1rem;">
    <div>
        <h1 style="font-size:1.5rem;font-weight:700;color:var(--text-main);margin:0 0 .25rem;">Tableau de bord</h1>
        <p style="color:var(--text-muted);font-size:.9rem;margin:0;">Vue d'ensemble de l'activité de la plateforme</p>
    </div>
    <div style="font-size:.75rem;color:var(--text-muted);display:flex;align-items:center;gap:.4rem;">
        <?= icon('clock', 'icon-xs') ?>
        Mis à jour maintenant
    </div>
</div>

<!-- Cartes statistiques -->
<div class="grid-4" style="margin-bottom:var(--space-8);">

    <!-- Utilisateurs -->
    <div class="stat-card-pro" style="--card-accent:var(--primary);">
        <div class="stat-header">
            <span class="stat-label">Utilisateurs</span>
            <?= iconBox('users', 'primary', 'md') ?>
        </div>
        <div class="stat-value"><?= $stats['total_users'] ?></div>
        <div class="stat-footer">
            <span class="stat-change stat-change-neutral"><?= icon('graduation-cap', 'icon-xs') ?> <?= $stats['total_students'] ?> étudiants</span>
            <span style="margin-left:auto;"><?= $stats['total_recruiters'] ?> recruteurs</span>
        </div>
    </div>

    <!-- Offres actives -->
    <div class="stat-card-pro" style="--card-accent:var(--success);">
        <div class="stat-header">
            <span class="stat-label">Offres actives</span>
            <?= iconBox('briefcase', 'success', 'md') ?>
        </div>
        <div class="stat-value"><?= $stats['active_offers'] ?></div>
        <div class="stat-footer">
            <span class="stat-change stat-change-up"><?= icon('trending-up', 'icon-xs') ?> +<?= $stats['active_offers'] ?></span>
            <span style="margin-left:auto;">/ <?= $stats['total_offers'] ?> total</span>
        </div>
    </div>

    <!-- Candidatures -->
    <div class="stat-card-pro" style="--card-accent:var(--info);">
        <div class="stat-header">
            <span class="stat-label">Candidatures</span>
            <?= iconBox('file-text', 'info', 'md') ?>
        </div>
        <div class="stat-value"><?= $stats['total_applications'] ?></div>
        <div class="stat-footer">
            <span class="stat-change stat-change-neutral"><?= icon('clock', 'icon-xs') ?> <?= $stats['pending_applications'] ?> en attente</span>
        </div>
    </div>

    <!-- Taux de réussite -->
    <div class="stat-card-pro" style="--card-accent:var(--warning);">
        <div class="stat-header">
            <span class="stat-label">Taux de réussite</span>
            <?= iconBox('target', 'warning', 'md') ?>
        </div>
        <div class="stat-value"><?= $convRate ?>%</div>
        <div class="stat-footer">
            <span class="stat-change stat-change-up"><?= icon('award', 'icon-xs') ?> <?= $stats['accepted_applications'] ?> stages acceptés</span>
        </div>
    </div>
</div>

<!-- Grille inférieure -->
<div class="grid-2">

    <!-- Utilisateurs récents -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title" style="display:flex;align-items:center;gap:.5rem;">
                <?= icon('users', 'icon-sm icon-primary') ?> Utilisateurs récents
            </h3>
            <a href="users.php" class="btn btn-secondary btn-sm"><?= icon('arrow-right', 'icon-xs') ?> Gérer</a>
        </div>
        <div class="table-container" style="border:none;margin-top:1rem;">
            <table>
                <thead>
                    <tr>
                        <th>Utilisateur</th>
                        <th>Rôle</th>
                        <th>Infos</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentUsers as $user): ?>
                        <tr>
                            <td>
                                <div style="display:flex;align-items:center;gap:.625rem;">
                                    <div class="avatar" style="width:30px;height:30px;font-size:.75rem;">
                                        <?= strtoupper(substr($user['first_name'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <div style="font-weight:600;color:var(--text-main);font-size:.875rem;">
                                            <?= escape($user['first_name'] . ' ' . $user['last_name']) ?>
                                        </div>
                                        <div style="font-size:.75rem;color:var(--text-muted);"><?= escape($user['email']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge <?= $user['role'] === 'student' ? 'badge-info' : 'badge-success' ?>">
                                    <?= $user['role'] === 'student' ? icon('graduation-cap', 'icon-xs') : icon('building', 'icon-xs') ?>
                                    <?= ucfirst($user['role']) ?>
                                </span>
                            </td>
                            <td style="font-size:.8rem;color:var(--text-muted);"><?= escape($user['extra_info'] ?? '—') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Accès rapides + Système -->
    <div style="display:flex;flex-direction:column;gap:var(--space-4);">

        <!-- Actions rapides -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title" style="display:flex;align-items:center;gap:.5rem;">
                    <?= icon('zap', 'icon-sm icon-warning') ?> Actions rapides
                </h3>
            </div>
            <div style="display:flex;flex-direction:column;gap:.625rem;margin-top:1rem;">
                <a href="users.php" class="btn btn-secondary" style="justify-content:flex-start;gap:.625rem;">
                    <?= iconBox('users', 'primary', 'sm') ?> Gérer les utilisateurs
                    <?= icon('chevron-right', 'icon-xs icon-muted') ?>
                </a>
                <a href="statistics.php" class="btn btn-secondary" style="justify-content:flex-start;gap:.625rem;">
                    <?= iconBox('bar-chart-2', 'info', 'sm') ?> Statistiques détaillées
                    <?= icon('chevron-right', 'icon-xs icon-muted') ?>
                </a>
            </div>
        </div>

        <!-- Synthèse -->
        <div class="card" style="background:var(--primary-light);border-color:var(--primary-border);">
            <div style="display:flex;align-items:center;gap:.75rem;margin-bottom:.875rem;">
                <?= iconBox('layers', 'primary', 'sm') ?>
                <span style="font-weight:600;font-size:.875rem;color:var(--text-main);">Synthèse plateforme</span>
            </div>
            <div class="kpi-row">
                <span class="kpi-name">Offres / Candidatures</span>
                <span class="kpi-value"><?= $stats['total_offers'] ?> / <?= $stats['total_applications'] ?></span>
            </div>
            <div class="kpi-row">
                <span class="kpi-name">Taux d'acceptation</span>
                <span class="kpi-value" style="color:var(--success);"><?= $convRate ?>%</span>
            </div>
            <div class="kpi-row">
                <span class="kpi-name">Offres actives</span>
                <span class="kpi-value"><?= $stats['active_offers'] ?></span>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
