<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/icons.php';

requireRole(ROLE_STUDENT);

$userId = getCurrentUserId();
$db = getDB();

$stmt = $db->prepare("SELECT COUNT(*) as total FROM applications WHERE student_id = :uid");
$stmt->execute(['uid' => $userId]);
$totalApplications = (int)$stmt->fetch()['total'];

$stmt = $db->prepare("SELECT COUNT(*) as total FROM applications WHERE student_id = :uid AND status = :s");
$stmt->execute(['uid' => $userId, 's' => STATUS_IN_PROGRESS]);
$inProgress = (int)$stmt->fetch()['total'];

$stmt->execute(['uid' => $userId, 's' => STATUS_ACCEPTED]);
$accepted = (int)$stmt->fetch()['total'];

$stmt = $db->query("SELECT COUNT(*) as total FROM offers WHERE status='active' AND deadline >= CURDATE()");
$activeOffers = (int)$stmt->fetch()['total'];

$stmt = $db->prepare("
    SELECT a.*, o.title, o.location, r.company_name
    FROM applications a
    JOIN offers o ON a.offer_id = o.id
    JOIN users u ON o.recruiter_id = u.id
    JOIN recruiter_profiles r ON u.id = r.user_id
    WHERE a.student_id = :uid
    ORDER BY a.applied_at DESC LIMIT 5
");
$stmt->execute(['uid' => $userId]);
$recentApplications = $stmt->fetchAll();

$stmt = $db->query("
    SELECT o.*, r.company_name
    FROM offers o
    JOIN users u ON o.recruiter_id = u.id
    JOIN recruiter_profiles r ON u.id = r.user_id
    WHERE o.status='active' AND o.deadline >= CURDATE()
    ORDER BY o.created_at DESC LIMIT 4
");
$recentOffers = $stmt->fetchAll();

$stmt = $db->prepare("SELECT * FROM student_profiles WHERE user_id = :uid");
$stmt->execute(['uid' => $userId]);
$profile = $stmt->fetch();

// Notifications récentes
$stmt = $db->prepare("
    SELECT * FROM notifications WHERE user_id = :uid
    ORDER BY created_at DESC LIMIT 5
");
$stmt->execute(['uid' => $userId]);
$notifications = $stmt->fetchAll();

$stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND is_read = 0");
$stmt->execute(['uid' => $userId]);
$unreadCount = (int)$stmt->fetchColumn();

$pageTitle = 'Tableau de bord';
include __DIR__ . '/../layouts/header.php';
include __DIR__ . '/../layouts/navbar.php';
?>

<section class="mb-8">
    <h1 class="mb-2">Bonjour, <?= escape(getCurrentUserName()) ?> !!</h1>
    <p class="text-lg text-muted">Prêt à trouver votre prochain stage ? Explorez les opportunités CENADI.</p>
</section>

<?php if (!$profile || empty($profile['cv_path'])): ?>
<div class="alert alert-warning mb-8">
    <span style="font-size:1.4rem;"></span>
    <div style="flex:1;">
        <h4 class="mb-1" style="color:var(--warningi);font-size:.95rem;">Profil incomplet</h4>
        <p class="mb-0 text-sm" style="color:var(--warningi)">Ajoutez votre CV pour maximiser vos chances d'être sélectionné.</p>
    </div>
    <a href="profile.php" class="btn btn-sm" style="background:var(--warningi);color:#fff;border:none;white-space:nowrap;">
        Compléter →
    </a>
</div>
<?php endif; ?>

<!-- KPIs — 4 colonnes -->
<div class="grid-cols-4 mb-8">
    <div class="stat-card">
        <div class="stat-icon" style="background:var(--info-light);color:var(--info); border-radius: 100px;"></div>
        <div class="stat-value"><?= $totalApplications ?></div>
        <div class="stat-label">Candidatures envoyées</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:var(--warning-light);color:var(--warning); border-radius: 100px;"></div>
        <div class="stat-value"><?= $inProgress ?></div>
        <div class="stat-label">En cours d'examen</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:var(--success-light);color:var(--success); border-radius: 100px;"></div>
        <div class="stat-value"><?= $accepted ?></div>
        <div class="stat-label">Offres acceptées</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:var(--primary-light);color:var(--primary); border-radius: 100px;"></div>
        <div class="stat-value"><?= $activeOffers ?></div>
        <div class="stat-label">Offres disponibles</div>
    </div>
</div>

<!-- Contenu principal — 2 colonnes -->
<div class="grid-cols-2 mb-6">
    <!-- Candidatures récentes -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Mes candidatures récentes</h3>
            <a href="applications.php" class="btn btn-secondary btn-sm">Voir tout</a>
        </div>
        <?php if (empty($recentApplications)): ?>
            <div class="text-center py-12">
                <p class="text-muted mb-4">Aucune candidature pour l'instant.</p>
                <a href="offers.php" class="btn btn-primary btn-sm">Trouver un stage</a>
            </div>
        <?php else: ?>
            <table style="margin-top:var(--space-2);">
                <thead>
                    <tr>
                        <th>Offre</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentApplications as $app): ?>
                    <tr>
                        <td>
                            <div class="font-semibold text-white" style="font-size:.9rem;"><?= escape($app['title']) ?></div>
                            <div class="text-xs text-muted"><?= escape($app['company_name']) ?></div>
                        </td>
                        <td>
                            <span class="badge <?= $app['status'] === 'accepted' ? 'badge-success' : ($app['status'] === 'rejected' ? 'badge-danger' : 'badge-info') ?>">
                                <?= getStatusLabel($app['status']) ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <!-- Nouvelles opportunités -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Nouvelles opportunités</h3>
            <a href="offers.php" class="btn btn-secondary btn-sm">Voir tout</a>
        </div>
        <div class="flex flex-col gap-3" style="margin-top:var(--space-3);">
            <?php if (empty($recentOffers)): ?>
                <p class="text-muted text-center py-8">Aucune offre disponible pour le moment.</p>
            <?php else: ?>
                <?php foreach ($recentOffers as $offer): ?>
                <div style="padding:var(--space-4);background:var(--bg-app);border:1px solid var(--gray-800);border-radius:var(--radius-md);display:flex;justify-content:space-between;align-items:center;gap:var(--space-3);">
                    <div style="min-width:0;">
                        <h4 class="mb-1" style="font-size:.9rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= escape($offer['title']) ?></h4>
                        <div class="flex items-center gap-3 text-xs">
                            <span class="font-bold text-primary"><?= escape($offer['company_name']) ?></span>
                            <span class="text-muted">📍 <?= escape($offer['location']) ?></span>
                        </div>
                    </div>
                    <a href="offer_detail.php?id=<?= $offer['id'] ?>" class="btn btn-secondary btn-sm" style="flex-shrink:0;">Voir</a>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Notifications section -->
<div id="notifications" class="card">
    <div class="card-header">
        <h3 class="card-title" style="display:flex;align-items:center;gap:.5rem;">
            🔔 Mes notifications
            <?php if ($unreadCount > 0): ?>
                <span style="background:var(--danger);color:#fff;font-size:.65rem;font-weight:700;padding:.15rem .45rem;border-radius:var(--radius-full);"><?= $unreadCount ?> nouvelles</span>
            <?php endif; ?>
        </h3>
    </div>
    <?php if (empty($notifications)): ?>
        <p class="text-muted text-center py-8">Aucune notification pour le moment.</p>
    <?php else: ?>
        <div class="flex flex-col gap-3" style="margin-top:var(--space-3);">
            <?php foreach ($notifications as $notif): ?>
            <div style="display:flex;align-items:flex-start;gap:var(--space-3);padding:var(--space-3) var(--space-4);background:<?= $notif['is_read'] ? 'transparent' : 'var(--primary-light)' ?>;border-radius:var(--radius-md);border-left:3px solid <?= $notif['is_read'] ? 'var(--gray-800)' : 'var(--primary)' ?>;">
                <span style="font-size:1.2rem;margin-top:.1rem;"><?= $notif['related_type'] === 'application' ? '📋' : ($notif['related_type'] === 'offer' ? '💼' : '📢') ?></span>
                <div style="flex:1;min-width:0;">
                    <div style="font-size:.875rem;font-weight:600;color:var(--white);margin-bottom:.2rem;"><?= escape($notif['title']) ?></div>
                    <div style="font-size:.8rem;color:var(--text-muted);"><?= escape($notif['message']) ?></div>
                    <div style="font-size:.7rem;color:var(--text-muted);margin-top:.3rem;"><?= timeAgo($notif['created_at']) ?></div>
                </div>
                <?php if (!$notif['is_read']): ?>
                <span style="width:8px;height:8px;background:var(--primary);border-radius:50%;flex-shrink:0;margin-top:.4rem;"></span>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
