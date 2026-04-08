<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/icons.php';

requireRole(ROLE_RECRUITER);

$userId = getCurrentUserId();
$db = getDB();

$statusFilter = sanitizeInput($_GET['status'] ?? '');
$page = max(1, intval($_GET['page'] ?? 1));

$where = ["o.recruiter_id = :user_id"];
$params = ['user_id' => $userId];

if (!empty($statusFilter)) {
    $where[] = "o.status = :status";
    $params['status'] = $statusFilter;
}

$whereClause = implode(' AND ', $where);

$stmt = $db->prepare("SELECT COUNT(*) as total FROM offers o WHERE $whereClause");
$stmt->execute($params);
$totalOffers = $stmt->fetch()['total'];

$pagination = calculatePagination($totalOffers, $page);

$stmt = $db->prepare("
    SELECT o.*, 
           (SELECT COUNT(*) FROM applications WHERE offer_id = o.id) as total_applications,
           (SELECT COUNT(*) FROM applications WHERE offer_id = o.id AND status = :status_received) as new_applications
    FROM offers o
    WHERE $whereClause
    ORDER BY o.created_at DESC
    LIMIT {$pagination['items_per_page']} OFFSET {$pagination['offset']}
");
$params['status_received'] = STATUS_RECEIVED;
$stmt->execute($params);
$offers = $stmt->fetchAll();

$stats = [];
foreach ([OFFER_ACTIVE, OFFER_CLOSED, OFFER_DRAFT] as $status) {
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM offers WHERE recruiter_id = :user_id AND status = :status");
    $stmt->execute(['user_id' => $userId, 'status' => $status]);
    $stats[$status] = $stmt->fetch()['count'];
}

$pageTitle = 'Mes offres';
include __DIR__ . '/../layouts/header.php';
include __DIR__ . '/../layouts/navbar.php';
?>

<div class="mb-8 flex justify-between items-center flex-wrap gap-4">
    <div>
        <h1 class="mb-1">Mes offres de stage</h1>
        <p class="text-muted">Gérez vos annonces et suivez les candidatures reçues.</p>
    </div>
    <a href="offer_create.php" class="btn btn-primary">+ Créer une offre</a>
</div>

<div class="grid grid-cols-3 gap-6 mb-8">
    <div class="card" style="padding: var(--space-4); text-align: center;">
        <div class="text-xs text-muted uppercase mb-1">Actives</div>
        <div class="text-2xl font-bold text-success"><?= $stats[OFFER_ACTIVE] ?></div>
    </div>
    <div class="card" style="padding: var(--space-4); text-align: center;">
        <div class="text-xs text-muted uppercase mb-1">Fermées</div>
        <div class="text-2xl font-bold text-muted"><?= $stats[OFFER_CLOSED] ?></div>
    </div>
    <div class="card" style="padding: var(--space-4); text-align: center;">
        <div class="text-xs text-muted uppercase mb-1">Brouillons</div>
        <div class="text-2xl font-bold text-warning"><?= $stats[OFFER_DRAFT] ?></div>
    </div>
</div>

<div class="card mb-6">
    <div class="flex items-center gap-4 flex-wrap">
        <span class="text-sm font-bold text-muted">Filtrer :</span>
        <div class="flex gap-2">
            <a href="offers.php" class="badge <?= empty($statusFilter) ? 'badge-info' : 'btn-secondary' ?>" style="padding: 4px 12px;">Toutes</a>
            <a href="?status=<?= OFFER_ACTIVE ?>" class="badge <?= $statusFilter === OFFER_ACTIVE ? 'badge-success' : 'btn-secondary' ?>" style="padding: 4px 12px;">Actives</a>
            <a href="?status=<?= OFFER_CLOSED ?>" class="badge <?= $statusFilter === OFFER_CLOSED ? 'badge-danger' : 'btn-secondary' ?>" style="padding: 4px 12px;">Fermées</a>
            <a href="?status=<?= OFFER_DRAFT ?>" class="badge <?= $statusFilter === OFFER_DRAFT ? 'badge-warning' : 'btn-secondary' ?>" style="padding: 4px 12px;">Brouillons</a>
        </div>
    </div>
</div>

<div class="flex flex-col gap-4">
    <?php if (empty($offers)): ?>
        <div class="card text-center py-12">
            <p class="text-muted">Aucune offre trouvée.</p>
        </div>
    <?php else: ?>
        <?php foreach ($offers as $offer): ?>
            <div class="card">
                <div class="flex justify-between items-start flex-wrap gap-4">
                    <div style="flex: 1;">
                        <div class="flex items-center gap-3 mb-2">
                            <h3 class="mb-0" style="font-size: 1.1rem;"><?= escape($offer['title']) ?></h3>
                            <span class="badge <?= $offer['status'] === 'active' ? 'badge-success' : ($offer['status'] === 'draft' ? 'badge-warning' : 'badge-danger') ?>">
                                <?= getStatusLabel($offer['status'], 'offer') ?>
                            </span>
                        </div>
                        <div class="flex gap-4 text-xs text-muted mb-4">
                            <span>📍 <?= escape($offer['location']) ?></span>
                            <span>📅 Limite : <?= formatDate($offer['deadline']) ?></span>
                            <span class="text-primary font-bold"><?= $offer['total_applications'] ?> candidature(s)</span>
                            <?php if ($offer['new_applications'] > 0): ?>
                                <span class="text-success font-bold">(<?= $offer['new_applications'] ?> nouvelle(s))</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="flex gap-2">
                        <a href="applications.php?offer_id=<?= $offer['id'] ?>" class="btn btn-secondary btn-sm">Candidatures</a>
                        <a href="offer_edit.php?id=<?= $offer['id'] ?>" class="btn btn-secondary btn-sm">Modifier</a>
                        <a href="offer_delete.php?id=<?= $offer['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Supprimer cette offre ?')">Supprimer</a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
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
