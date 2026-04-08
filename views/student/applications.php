<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/icons.php';

requireRole(ROLE_STUDENT);

$userId = getCurrentUserId();
$db = getDB();

$statusFilter = sanitizeInput($_GET['status'] ?? '');
$page = max(1, intval($_GET['page'] ?? 1));

$where = ["a.student_id = :student_id"];
$params = ['student_id' => $userId];

if (!empty($statusFilter)) {
    $where[] = "a.status = :status";
    $params['status'] = $statusFilter;
}

$whereClause = implode(' AND ', $where);

$stmt = $db->prepare("SELECT COUNT(*) as total FROM applications a WHERE $whereClause");
$stmt->execute($params);
$totalApplications = $stmt->fetch()['total'];

$pagination = calculatePagination($totalApplications, $page);

$stmt = $db->prepare("
    SELECT a.*, o.title, o.location, o.duration_months, o.deadline,
           r.company_name, r.company_address
    FROM applications a
    JOIN offers o ON a.offer_id = o.id
    JOIN users u ON o.recruiter_id = u.id
    JOIN recruiter_profiles r ON u.id = r.user_id
    WHERE $whereClause
    ORDER BY a.applied_at DESC
    LIMIT {$pagination['items_per_page']} OFFSET {$pagination['offset']}
");
$stmt->execute($params);
$applications = $stmt->fetchAll();

$stats = [];
foreach ([STATUS_RECEIVED, STATUS_IN_PROGRESS, STATUS_ACCEPTED, STATUS_REJECTED] as $status) {
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM applications WHERE student_id = :student_id AND status = :status");
    $stmt->execute(['student_id' => $userId, 'status' => $status]);
    $stats[$status] = $stmt->fetch()['count'];
}

$pageTitle = 'Mes candidatures';
include __DIR__ . '/../layouts/header.php';
include __DIR__ . '/../layouts/navbar.php';
?>

<div class="mb-8">
    <h1 class="mb-1">Mes candidatures</h1>
    <p class="text-muted">Suivez l'évolution de vos demandes de stage en temps réel.</p>
</div>

<div class="grid grid-cols-4 gap-6 mb-8">
    <div class="card" style="padding: var(--space-4); text-align: center;">
        <div class="text-xs text-muted uppercase mb-1">Envoyées</div>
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
        <span class="text-sm font-bold text-muted">Filtrer :</span>
        <div class="flex gap-2">
            <a href="applications.php" class="badge <?= empty($statusFilter) ? 'badge-info' : 'btn-secondary' ?>" style="padding: 4px 12px;">Toutes</a>
            <a href="?status=<?= STATUS_RECEIVED ?>" class="badge <?= $statusFilter === STATUS_RECEIVED ? 'badge-info' : 'btn-secondary' ?>" style="padding: 4px 12px;">Reçues</a>
            <a href="?status=<?= STATUS_IN_PROGRESS ?>" class="badge <?= $statusFilter === STATUS_IN_PROGRESS ? 'badge-warning' : 'btn-secondary' ?>" style="padding: 4px 12px;">En cours</a>
            <a href="?status=<?= STATUS_ACCEPTED ?>" class="badge <?= $statusFilter === STATUS_ACCEPTED ? 'badge-success' : 'btn-secondary' ?>" style="padding: 4px 12px;">Acceptées</a>
            <a href="?status=<?= STATUS_REJECTED ?>" class="badge <?= $statusFilter === STATUS_REJECTED ? 'badge-danger' : 'btn-secondary' ?>" style="padding: 4px 12px;">Refusées</a>
        </div>
    </div>
</div>

<div class="table-container">
    <table>
        <thead>
            <tr>
                <th>Offre & Entreprise</th>
                <th>Date d'envoi</th>
                <th>Statut</th>
                <th class="text-right">Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($applications)): ?>
                <tr><td colspan="4" class="text-center py-12 text-muted">Aucune candidature trouvée.</td></tr>
            <?php else: ?>
                <?php foreach ($applications as $app): ?>
                    <tr>
                        <td>
                            <div class="font-bold text-white"><?= escape($app['title']) ?></div>
                            <div class="text-xs text-primary font-bold"><?= escape($app['company_name']) ?></div>
                            <div class="text-xs text-muted mt-1">📍 <?= escape($app['location']) ?></div>
                        </td>
                        <td>
                            <div class="text-sm text-white"><?= formatDate($app['applied_at']) ?></div>
                            <div class="text-xs text-muted"><?= timeAgo($app['applied_at']) ?></div>
                        </td>
                        <td>
                            <span class="badge <?= $app['status'] === STATUS_ACCEPTED ? 'badge-success' : ($app['status'] === STATUS_REJECTED ? 'badge-danger' : ($app['status'] === STATUS_IN_PROGRESS ? 'badge-warning' : 'badge-info')) ?>">
                                <?= getStatusLabel($app['status']) ?>
                            </span>
                        </td>
                        <td class="text-right">
                            <a href="offer_detail.php?id=<?= $app['offer_id'] ?>" class="btn btn-secondary btn-sm">Voir l'offre</a>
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
            <a href="?page=<?= $i ?><?= $statusFilter ? '&status='.$statusFilter : '' ?>" 
               class="btn btn-sm <?= $i === $page ? 'btn-primary' : 'btn-secondary' ?>">
                <?= $i ?>
            </a>
        <?php endfor; ?>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
