<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/icons.php';

requireRole(ROLE_RECRUITER);

$userId = getCurrentUserId();
$db = getDB();

// ── Action rapide depuis la liste (accepter / refuser sans ouvrir le détail) ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['quick_action'])) {
    $appId    = intval($_POST['app_id'] ?? 0);
    $newStatus = sanitizeInput($_POST['quick_action']);

    if ($appId && in_array($newStatus, [STATUS_ACCEPTED, STATUS_REJECTED, STATUS_IN_PROGRESS])) {
        // Vérifier que cette candidature appartient bien au recruteur
        $stmtCheck = $db->prepare("
            SELECT a.id, a.status FROM applications a
            JOIN offers o ON a.offer_id = o.id
            WHERE a.id = :id AND o.recruiter_id = :uid
        ");
        $stmtCheck->execute(['id' => $appId, 'uid' => $userId]);
        $existing = $stmtCheck->fetch();

        if ($existing && $existing['status'] !== $newStatus) {
            $db->beginTransaction();
            try {
                // Mettre à jour le statut + marquer comme lu
                $stmtU = $db->prepare("
                    UPDATE applications
                    SET status = :status,
                        recruiter_read_at = COALESCE(recruiter_read_at, NOW())
                    WHERE id = :id
                ");
                $stmtU->execute(['status' => $newStatus, 'id' => $appId]);

                // Envoyer la notification à l'étudiant
                $notif = new Notification($db);
                $notif->notifyStatusChange($appId, $newStatus);

                $db->commit();

                $label = $newStatus === STATUS_ACCEPTED ? 'acceptée ✅' : ($newStatus === STATUS_REJECTED ? 'refusée' : 'mise à jour');
                setFlashMessage(MSG_SUCCESS, "Candidature $label — l'étudiant a été notifié.");
            } catch (Exception $e) {
                $db->rollBack();
                setFlashMessage(MSG_ERROR, "Erreur lors de la mise à jour.");
            }
        }
    }
    // Rediriger pour éviter le re-POST
    $qs = $_SERVER['QUERY_STRING'] ? '?' . $_SERVER['QUERY_STRING'] : '';
    redirect(BASE_URL . '/views/recruiter/applications.php' . $qs);
}


$statusFilter = sanitizeInput($_GET['status'] ?? '');
$offerIdFilter = intval($_GET['offer_id'] ?? 0);
$page = max(1, intval($_GET['page'] ?? 1));

$where = ["o.recruiter_id = :user_id"];
$params = ['user_id' => $userId];

if (!empty($statusFilter)) {
    $where[] = "a.status = :status";
    $params['status'] = $statusFilter;
}

if ($offerIdFilter) {
    $where[] = "a.offer_id = :offer_id";
    $params['offer_id'] = $offerIdFilter;
}

$whereClause = implode(' AND ', $where);

$stmt = $db->prepare("SELECT COUNT(*) as total FROM applications a JOIN offers o ON a.offer_id = o.id WHERE $whereClause");
$stmt->execute($params);
$totalApplications = $stmt->fetch()['total'];

$pagination = calculatePagination($totalApplications, $page);

$stmt = $db->prepare("
    SELECT a.*, o.title as offer_title, o.location,
           u.first_name, u.last_name, u.email, u.phone,
           sp.university, sp.field_of_study, sp.academic_level
    FROM applications a
    JOIN offers o ON a.offer_id = o.id
    JOIN users u ON a.student_id = u.id
    LEFT JOIN student_profiles sp ON u.id = sp.user_id
    WHERE $whereClause
    ORDER BY a.applied_at DESC
    LIMIT {$pagination['items_per_page']} OFFSET {$pagination['offset']}
");
$stmt->execute($params);
$applications = $stmt->fetchAll();

$stats = [];
foreach ([STATUS_RECEIVED, STATUS_IN_PROGRESS, STATUS_ACCEPTED, STATUS_REJECTED] as $status) {
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM applications a JOIN offers o ON a.offer_id = o.id WHERE o.recruiter_id = :user_id AND a.status = :status");
    $stmt->execute(['user_id' => $userId, 'status' => $status]);
    $stats[$status] = $stmt->fetch()['count'];
}

$currentOffer = null;
if ($offerIdFilter) {
    $stmt = $db->prepare("SELECT title FROM offers WHERE id = :id AND recruiter_id = :user_id");
    $stmt->execute(['id' => $offerIdFilter, 'user_id' => $userId]);
    $currentOffer = $stmt->fetch();
}

$pageTitle = 'Candidatures reçues';
include __DIR__ . '/../layouts/header.php';
include __DIR__ . '/../layouts/navbar.php';
?>

<div class="mb-8">
    <h1 class="mb-1">Candidatures reçues</h1>
    <?php if ($currentOffer): ?>
        <p class="text-muted">Pour l'offre : <strong class="text-white"><?= escape($currentOffer['title']) ?></strong> <a href="applications.php" class="text-primary text-sm ml-2">Voir tout</a></p>
    <?php else: ?>
        <p class="text-muted">Consultez et traitez les candidatures de vos offres.</p>
    <?php endif; ?>
</div>

<div class="grid grid-cols-4 gap-6 mb-8">
    <div class="card" style="padding: var(--space-4); text-align: center;">
        <div class="text-xs text-muted uppercase mb-1">Nouvelles</div>
        <div class="text-2xl font-bold text-white"><?= $stats[STATUS_RECEIVED] ?></div>
    </div>
    <div class="card" style="padding: var(--space-4); text-align: center;">
        <div class="text-xs text-muted uppercase mb-1">En cours</div>
        <div class="text-2xl font-bold text-warning"><?= $stats[STATUS_IN_PROGRESS] ?></div>
    </div>
    <div class="card" style="padding: var(--space-4); text-align: center;">
        <div class="text-xs text-muted uppercase mb-1">Acceptées</div>
        <div class="text-2xl font-bold text-success"><?= $stats[STATUS_ACCEPTED] ?></div>
    </div>
    <div class="card" style="padding: var(--space-4); text-align: center;">
        <div class="text-xs text-muted uppercase mb-1">Refusées</div>
        <div class="text-2xl font-bold text-danger"><?= $stats[STATUS_REJECTED] ?></div>
    </div>
</div>

<div class="card mb-6">
    <div class="flex items-center gap-4 flex-wrap">
        <span class="text-sm font-bold text-muted">Filtrer par statut:</span>
        <div class="flex gap-2">
            <a href="applications.php<?= $offerIdFilter ? '?offer_id='.$offerIdFilter : '' ?>" class="badge <?= empty($statusFilter) ? 'badge-info' : 'btn-secondary' ?>" style="padding: 4px 12px;">Toutes</a>
            <a href="?status=<?= STATUS_RECEIVED ?><?= $offerIdFilter ? '&offer_id='.$offerIdFilter : '' ?>" class="badge <?= $statusFilter === STATUS_RECEIVED ? 'badge-info' : 'btn-secondary' ?>" style="padding: 4px 12px;">Nouvelles</a>
            <a href="?status=<?= STATUS_IN_PROGRESS ?><?= $offerIdFilter ? '&offer_id='.$offerIdFilter : '' ?>" class="badge <?= $statusFilter === STATUS_IN_PROGRESS ? 'badge-warning' : 'btn-secondary' ?>" style="padding: 4px 12px;">En cours</a>
            <a href="?status=<?= STATUS_ACCEPTED ?><?= $offerIdFilter ? '&offer_id='.$offerIdFilter : '' ?>" class="badge <?= $statusFilter === STATUS_ACCEPTED ? 'badge-success' : 'btn-secondary' ?>" style="padding: 4px 12px;">Acceptées</a>
            <a href="?status=<?= STATUS_REJECTED ?><?= $offerIdFilter ? '&offer_id='.$offerIdFilter : '' ?>" class="badge <?= $statusFilter === STATUS_REJECTED ? 'badge-danger' : 'btn-secondary' ?>" style="padding: 4px 12px;">Refusées</a>
        </div>
    </div>
</div>

<div class="table-container">
    <table>
        <thead>
            <tr>
                <th>Candidat</th>
                <th>Offre</th>
                <th>Statut</th>
                <th>Date</th>
                <th class="text-right">Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($applications)): ?>
                <tr><td colspan="5" class="text-center py-12 text-muted">Aucune candidature trouvée.</td></tr>
            <?php else: ?>
                <?php foreach ($applications as $app): ?>
                    <tr>
                        <td>
                            <div class="font-bold text-white"><?= escape($app['first_name'] . ' ' . $app['last_name']) ?></div>
                            <div class="text-xs text-muted"><?= escape($app['university']) ?></div>
                        </td>
                        <td><div class="text-sm text-white"><?= escape($app['offer_title']) ?></div></td>
                        <td>
                            <span class="badge <?= $app['status'] === 'accepted' ? 'badge-success' : ($app['status'] === 'rejected' ? 'badge-danger' : 'badge-info') ?>">
                                <?= getStatusLabel($app['status']) ?>
                            </span>
                        </td>
                        <td class="text-xs text-muted"><?= formatDate($app['applied_at']) ?></td>
                        <td class="text-right">
                            <a href="application_detail.php?id=<?= $app['id'] ?>" class="btn btn-secondary btn-sm">Détails</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php if ($pagination['total_pages'] > 1): ?>
    <div class="flex justify-center gap-2 mt-8">
        <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
            <a href="?page=<?= $i ?><?= $statusFilter ? '&status='.$statusFilter : '' ?><?= $offerIdFilter ? '&offer_id='.$offerIdFilter : '' ?>" 
               class="btn btn-sm <?= $i === $page ? 'btn-primary' : 'btn-secondary' ?>">
                <?= $i ?>
            </a>
        <?php endfor; ?>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
