<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/icons.php';

requireRole(ROLE_RECRUITER);

$userId = getCurrentUserId();
$db = getDB();

// Action rapide accepter/refuser depuis le dashboard
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['quick_action'])) {
    $appId     = intval($_POST['app_id'] ?? 0);
    $newStatus = sanitizeInput($_POST['quick_action']);
    if ($appId && in_array($newStatus, [STATUS_ACCEPTED, STATUS_REJECTED])) {
        $stmtCheck = $db->prepare("SELECT a.id, a.status FROM applications a JOIN offers o ON a.offer_id = o.id WHERE a.id = :id AND o.recruiter_id = :uid");
        $stmtCheck->execute(['id' => $appId, 'uid' => $userId]);
        $existing = $stmtCheck->fetch();
        if ($existing && $existing['status'] !== $newStatus) {
            try {
                $db->beginTransaction();
                $db->prepare("UPDATE applications SET status = :s, recruiter_read_at = COALESCE(recruiter_read_at, NOW()) WHERE id = :id")
                   ->execute(['s' => $newStatus, 'id' => $appId]);
                (new Notification($db))->notifyStatusChange($appId, $newStatus);
                $db->commit();
                $label = $newStatus === STATUS_ACCEPTED ? 'acceptée ✅' : 'refusée';
                setFlashMessage(MSG_SUCCESS, "Candidature $label — l'étudiant a été notifié.");
            } catch (Exception $e) {
                $db->rollBack();
                setFlashMessage(MSG_ERROR, "Erreur lors de la mise à jour.");
            }
        }
    }
    redirect(BASE_URL . '/views/recruiter/dashboard.php');
}

$stmt = $db->prepare("SELECT COUNT(*) as total FROM offers WHERE recruiter_id = :uid");
$stmt->execute(['uid' => $userId]);
$totalOffers = (int)$stmt->fetch()['total'];

$stmt = $db->prepare("SELECT COUNT(*) as total FROM offers WHERE recruiter_id = :uid AND status = :s");
$stmt->execute(['uid' => $userId, 's' => OFFER_ACTIVE]);
$activeOffers = (int)$stmt->fetch()['total'];

$stmt = $db->prepare("
    SELECT COUNT(*) as total FROM applications a
    JOIN offers o ON a.offer_id = o.id WHERE o.recruiter_id = :uid
");
$stmt->execute(['uid' => $userId]);
$totalApplications = (int)$stmt->fetch()['total'];

$stmt = $db->prepare("
    SELECT COUNT(*) as total FROM applications a
    JOIN offers o ON a.offer_id = o.id
    WHERE o.recruiter_id = :uid AND a.status = :s
");
$stmt->execute(['uid' => $userId, 's' => STATUS_RECEIVED]);
$pendingApplications = (int)$stmt->fetch()['total'];

$stmt = $db->prepare("
    SELECT a.*, o.title, u.first_name, u.last_name, u.email,
           sp.university, sp.field_of_study, sp.academic_level
    FROM applications a
    JOIN offers o ON a.offer_id = o.id
    JOIN users u ON a.student_id = u.id
    LEFT JOIN student_profiles sp ON u.id = sp.user_id
    WHERE o.recruiter_id = :uid
    ORDER BY a.applied_at DESC LIMIT 5
");
$stmt->execute(['uid' => $userId]);
$recentApplications = $stmt->fetchAll();

$stmt = $db->prepare("
    SELECT o.*, (SELECT COUNT(*) FROM applications WHERE offer_id = o.id) as application_count
    FROM offers o WHERE o.recruiter_id = :uid
    ORDER BY o.created_at DESC LIMIT 5
");
$stmt->execute(['uid' => $userId]);
$recentOffers = $stmt->fetchAll();

// Notifications
$stmt = $db->prepare("SELECT * FROM notifications WHERE user_id = :uid ORDER BY created_at DESC LIMIT 5");
$stmt->execute(['uid' => $userId]);
$notifications = $stmt->fetchAll();
$stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND is_read = 0");
$stmt->execute(['uid' => $userId]);
$unreadCount = (int)$stmt->fetchColumn();

// Infos entreprise CENADI
$stmt = $db->prepare("SELECT * FROM recruiter_profiles WHERE user_id = :uid");
$stmt->execute(['uid' => $userId]);
$recruiterProfile = $stmt->fetch();

$pageTitle = 'Tableau de bord';
include __DIR__ . '/../layouts/header.php';
include __DIR__ . '/../layouts/navbar.php';
?>

<div class="flex justify-between items-center mb-8" style="flex-wrap:wrap;gap:1rem;">
    <div>
        <h1 class="mb-1">Tableau de bord CENADI</h1>
        <p class="text-muted">
            <?php if ($recruiterProfile): ?>
                <?= escape($recruiterProfile['company_name']) ?> — Gérez vos offres et candidatures.
            <?php else: ?>
                Gérez vos offres et suivez les candidatures reçues.
            <?php endif; ?>
        </p>
    </div>
    <a href="offer_create.php" class="btn btn-primary">
        <span style="font-size:1.1rem;line-height:1;">+</span> Créer une offre
    </a>
</div>

<!-- KPIs -->
<div class="grid-cols-4 mb-8">
    <div class="stat-card">
        <div class="stat-icon" style="background:var(--bg-surface-light);color:var(--gray-400); border-radius: 100px;"></div>
        <div class="stat-value"><?= $totalOffers ?></div>
        <div class="stat-label">Offres totales</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:var(--success-light);color:var(--success); border-radius: 100px;"></div>
        <div class="stat-value"><?= $activeOffers ?></div>
        <div class="stat-label">Offres actives</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:var(--info-light);color:var(--info); border-radius: 100px;"></div>
        <div class="stat-value"><?= $totalApplications ?></div>
        <div class="stat-label">Candidatures reçues</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:var(--warning-light);color:var(--warning); border-radius: 100px;"></div>
        <div class="stat-value"><?= $pendingApplications ?></div>
        <div class="stat-label">En attente</div>
    </div>
</div>

<!-- Contenu principal — 2 colonnes -->
<div class="grid-cols-2 mb-6">
    <!-- Candidatures récentes -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                Candidatures récentes
                <?php if ($pendingApplications > 0): ?>
                    <span style="margin-left:.5rem;background:var(--danger);color:#fff;font-size:.65rem;font-weight:700;padding:.15rem .45rem;border-radius:var(--radius-full);"><?= $pendingApplications ?> nouvelles</span>
                <?php endif; ?>
            </h3>
            <a href="applications.php" class="btn btn-secondary btn-sm">Voir tout</a>
        </div>
        <div class="flex flex-col gap-3" style="margin-top:var(--space-3);">
            <?php if (empty($recentApplications)): ?>
                <p class="text-muted text-center py-8">Aucune candidature pour le moment.</p>
            <?php else: ?>
                <?php foreach ($recentApplications as $app): ?>
                <div style="padding:var(--space-4);background:var(--bg-app);border:1px solid var(--gray-800);border-radius:var(--radius-md);">
                    <div class="flex justify-between items-start mb-3">
                        <div>
                            <h4 class="mb-1" style="font-size:.9rem;"><?= escape($app['first_name'] . ' ' . $app['last_name']) ?></h4>
                            <div class="text-xs font-bold text-primary mb-1"><?= escape($app['title']) ?></div>
                            <div class="text-xs text-muted"><?= escape($app['university'] ?? 'Université non renseignée') ?></div>
                        </div>
                        <span class="badge <?= $app['status'] === STATUS_ACCEPTED ? 'badge-success' : ($app['status'] === STATUS_REJECTED ? 'badge-danger' : 'badge-info') ?>">
                            <?= getStatusLabel($app['status']) ?>
                        </span>
                    </div>
                    <a href="application_detail.php?id=<?= $app['id'] ?>" class="btn btn-secondary btn-sm btn-block">
                        Voir le profil
                    </a>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Offres récentes -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Mes offres récentes</h3>
            <a href="offers.php" class="btn btn-secondary btn-sm">Voir tout</a>
        </div>
        <div class="flex flex-col gap-3" style="margin-top:var(--space-3);">
            <?php if (empty($recentOffers)): ?>
                <div class="text-center py-8">
                    <p class="text-muted mb-4">Aucune offre publiée.</p>
                    <a href="offer_create.php" class="btn btn-primary btn-sm">Créer une offre</a>
                </div>
            <?php else: ?>
                <?php foreach ($recentOffers as $offer): ?>
                <div style="padding:var(--space-4);background:var(--bg-app);border:1px solid var(--gray-800);border-radius:var(--radius-md);">
                    <div class="flex justify-between items-start mb-3">
                        <div style="min-width:0;flex:1;">
                            <h4 class="mb-1" style="font-size:.9rem;"><?= escape($offer['title']) ?></h4>
                            <div class="text-xs text-muted">📍 <?= escape($offer['location']) ?> · <?= $offer['duration_months'] ?> mois</div>
                            <div class="text-xs font-bold text-primary" style="margin-top:.25rem;"><?= $offer['application_count'] ?> candidature<?= $offer['application_count'] > 1 ? 's' : '' ?></div>
                        </div>
                        <span class="badge <?= $offer['status'] === 'active' ? 'badge-success' : 'badge-danger' ?>" style="flex-shrink:0;margin-left:.5rem;">
                            <?= getStatusLabel($offer['status'], 'offer') ?>
                        </span>
                    </div>
                    <div class="flex gap-2">
                        <a href="offer_edit.php?id=<?= $offer['id'] ?>" class="btn btn-secondary btn-sm flex-1">Modifier</a>
                        <a href="applications.php?offer_id=<?= $offer['id'] ?>" class="btn btn-secondary btn-sm flex-1">Candidatures</a>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Notifications CENADI -->
<div id="notifications" class="card">
    <div class="card-header">
        <h3 class="card-title" style="display:flex;align-items:center;gap:.5rem;">
            🔔 Notifications CENADI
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
                <div style="flex:1;">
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
