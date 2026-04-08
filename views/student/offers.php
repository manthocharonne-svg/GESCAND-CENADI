<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/icons.php';

requireRole(ROLE_STUDENT);

$userId = getCurrentUserId();
$db = getDB();

$search = sanitizeInput($_GET['search'] ?? '');
$location = sanitizeInput($_GET['location'] ?? '');
$page = max(1, intval($_GET['page'] ?? 1));

$where = ["o.status = 'active'", "o.deadline >= CURDATE()"];
$params = [];

if (!empty($search)) {
    $where[] = "(o.title LIKE :search OR o.description LIKE :search OR r.company_name LIKE :search)";
    $params['search'] = "%$search%";
}

if (!empty($location)) {
    $where[] = "o.location LIKE :location";
    $params['location'] = "%$location%";
}

$whereClause = implode(' AND ', $where);

$stmt = $db->prepare("
    SELECT COUNT(*) as total
    FROM offers o
    JOIN users u ON o.recruiter_id = u.id
    JOIN recruiter_profiles r ON u.id = r.user_id
    WHERE $whereClause
");
$stmt->execute($params);
$totalOffers = $stmt->fetch()['total'];

$pagination = calculatePagination($totalOffers, $page);

$stmt = $db->prepare("
    SELECT o.*, r.company_name, r.company_description, r.logo_path,
           (SELECT COUNT(*) FROM applications WHERE offer_id = o.id AND student_id = :user_id) as has_applied
    FROM offers o
    JOIN users u ON o.recruiter_id = u.id
    JOIN recruiter_profiles r ON u.id = r.user_id
    WHERE $whereClause
    ORDER BY o.created_at DESC
    LIMIT {$pagination['items_per_page']} OFFSET {$pagination['offset']}
");
$params['user_id'] = $userId;
$stmt->execute($params);
$offers = $stmt->fetchAll();

$pageTitle = 'Offres de stage';
include __DIR__ . '/../layouts/header.php';
include __DIR__ . '/../layouts/navbar.php';
?>

<div class="mb-8">
    <h1 class="mb-2">Offres de stage</h1>
    <p class="text-muted"><?= $totalOffers ?> offre<?= $totalOffers > 1 ? 's' : '' ?> disponible<?= $totalOffers > 1 ? 's' : '' ?> pour booster votre carrière.</p>
</div>

<div class="card mb-8">
    <form method="GET" action="" class="flex gap-4 items-end flex-wrap">
        <div class="form-group mb-0" style="flex: 1; min-width: 200px;">
            <label for="search" class="form-label">Rechercher</label>
            <input type="text" id="search" name="search" value="<?= escape($search) ?>" placeholder="Titre, entreprise..." class="form-control">
        </div>
        <div class="form-group mb-0" style="flex: 1; min-width: 200px;">
            <label for="location" class="form-label">Localisation</label>
            <input type="text" id="location" name="location" value="<?= escape($location) ?>" placeholder="Ville, région..." class="form-control">
        </div>
        <button type="submit" class="btn btn-primary" style="height: 42px;">
            <span>🔍</span> Rechercher
        </button>
        <?php if (!empty($search) || !empty($location)): ?>
            <a href="offers.php" class="btn btn-secondary" style="height: 42px;">Réinitialiser</a>
        <?php endif; ?>
    </form>
</div>

<?php if (empty($offers)): ?>
    <div class="card text-center py-16">
        <div style="font-size: 3rem; margin-bottom: var(--space-4);">💼</div>
        <h3 class="mb-2">Aucune offre trouvée</h3>
        <p class="text-muted">Essayez de modifier vos critères de recherche.</p>
        <a href="offers.php" class="btn btn-secondary mt-4">Voir toutes les offres</a>
    </div>
<?php else: ?>
    <div class="flex flex-col gap-6">
        <?php foreach ($offers as $offer): ?>
            <div class="card animate-fade-in">
                <div class="flex justify-between items-start flex-wrap gap-4">
                    <div class="flex gap-6 flex-1">
                        <!-- Logo de l'entreprise -->
                        <div style="flex-shrink: 0;">
                            <div class="avatar" style="width: 64px; height: 64px; background: var(--bg-app); border: 1px solid var(--gray-800); border-radius: var(--radius-md); font-size: 1.5rem;">
                                <?php if (!empty($offer['logo_path'])): ?>
                                    <img src="<?= UPLOADS_URL ?>/logos/<?= $offer['logo_path'] ?>" alt="Logo" style="width: 100%; height: 100%; object-fit: contain;">
                                <?php else: ?>
                                    🏢
                                <?php endif; ?>
                            </div>
                        </div>

                        <div style="flex: 1;">
                            <div class="flex items-center gap-3 mb-2">
                                <h3 class="mb-0" style="font-size: 1.25rem;">
                                    <a href="offer_detail.php?id=<?= $offer['id'] ?>" class="text-white hover:text-primary">
                                        <?= escape($offer['title']) ?>
                                    </a>
                                </h3>
                                <?php if ($offer['has_applied']): ?>
                                    <span class="badge badge-success">✓ Postulé</span>
                                <?php endif; ?>
                            </div>
                            <p class="font-bold text-primary mb-3"><?= escape($offer['company_name']) ?></p>
                            <p class="text-muted text-sm mb-6" style="max-width: 800px;"><?= escape(truncate($offer['description'], 180)) ?></p>
                            
                            <div class="flex flex-wrap items-center gap-6 text-xs text-muted">
                                <span class="flex items-center gap-2">📍 <?= escape($offer['location']) ?></span>
                                <?php if ($offer['duration_months']): ?>
                                    <span class="flex items-center gap-2">⏱️ <?= $offer['duration_months'] ?> mois</span>
                                <?php endif; ?>
                                <span class="flex items-center gap-2">📅 Limite: <?= formatDate($offer['deadline']) ?></span>
                                <span>Publié <?= timeAgo($offer['created_at']) ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="flex flex-col gap-2" style="min-width: 140px;">
                        <a href="offer_detail.php?id=<?= $offer['id'] ?>" class="btn btn-primary btn-sm">Détails</a>
                        <?php if (!$offer['has_applied']): ?>
                            <a href="apply.php?id=<?= $offer['id'] ?>" class="btn btn-secondary btn-sm">Postuler</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if ($pagination['total_pages'] > 1): ?>
        <div class="flex justify-between items-center mt-8 card" style="padding: var(--space-4);">
            <div class="text-sm text-muted">
                Page <?= $page ?> sur <?= $pagination['total_pages'] ?>
            </div>
            <div class="flex gap-2">
                <?php if ($pagination['has_prev']): ?>
                    <a href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&location=<?= urlencode($location) ?>" class="btn btn-secondary btn-sm">Précédent</a>
                <?php endif; ?>
                <?php if ($pagination['has_next']): ?>
                    <a href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&location=<?= urlencode($location) ?>" class="btn btn-secondary btn-sm">Suivant</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
