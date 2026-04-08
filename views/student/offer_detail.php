<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/icons.php';

requireRole(ROLE_STUDENT);

$userId = getCurrentUserId();
$offerId = intval($_GET['id'] ?? 0);

if (!$offerId) {
    setFlashMessage(MSG_ERROR, "Offre introuvable.");
    redirect(BASE_URL . '/views/student/offers.php');
}

$db = getDB();

$stmt = $db->prepare("
    SELECT o.*, r.company_name, r.company_description, r.company_address, r.website, r.logo_path,
           u.email as recruiter_email, u.phone as recruiter_phone,
           (SELECT COUNT(*) FROM applications WHERE offer_id = o.id AND student_id = :user_id) as has_applied
    FROM offers o
    JOIN users u ON o.recruiter_id = u.id
    JOIN recruiter_profiles r ON u.id = r.user_id
    WHERE o.id = :offer_id
");
$stmt->execute(['offer_id' => $offerId, 'user_id' => $userId]);
$offer = $stmt->fetch();

if (!$offer) {
    setFlashMessage(MSG_ERROR, "Offre introuvable.");
    redirect(BASE_URL . '/views/student/offers.php');
}

$isExpired = isPastDate($offer['deadline']);
$pageTitle = escape($offer['title']);
include __DIR__ . '/../layouts/header.php';
include __DIR__ . '/../layouts/navbar.php';
?>

<div class="mb-8">
    <a href="offers.php" class="text-sm text-muted hover:text-primary mb-4 inline-block">← Retour aux offres</a>
    <div class="flex justify-between items-start flex-wrap gap-6">
        <div class="flex gap-6 flex-1 min-width-300">
            <!-- Logo de l'entreprise -->
            <div style="flex-shrink: 0;">
                <div class="avatar" style="width: 80px; height: 80px; background: var(--bg-surface); border: 1px solid var(--gray-800); border-radius: var(--radius-lg); font-size: 2rem;">
                    <?php if (!empty($offer['logo_path'])): ?>
                        <img src="<?= UPLOADS_URL ?>/logos/<?= $offer['logo_path'] ?>" alt="Logo" style="width: 100%; height: 100%; object-fit: contain;">
                    <?php else: ?>
                        🏢
                    <?php endif; ?>
                </div>
            </div>

            <div style="flex: 1;">
                <h1 class="mb-2"><?= escape($offer['title']) ?></h1>
                <p class="text-xl text-primary font-bold mb-4"><?= escape($offer['company_name']) ?></p>
                
                <div class="flex flex-wrap gap-6 text-sm text-muted">
                    <span class="flex items-center gap-2">📍 <?= escape($offer['location']) ?></span>
                    <?php if ($offer['duration_months']): ?>
                        <span class="flex items-center gap-2">⏱️ <?= $offer['duration_months'] ?> mois</span>
                    <?php endif; ?>
                    <?php if ($offer['salary']): ?>
                        <span class="flex items-center gap-2">💰 <?= escape($offer['salary']) ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="flex flex-col items-end gap-3">
            <span class="badge <?= $offer['status'] === OFFER_ACTIVE ? 'badge-success' : 'badge-danger' ?>">
                <?= getStatusLabel($offer['status'], 'offer') ?>
            </span>
            <p class="text-xs text-muted">Publiée le <?= formatDate($offer['created_at']) ?></p>
        </div>
    </div>
</div>

<div class="grid grid-cols-3 gap-8">
    <div class="col-span-2">
        <div class="card mb-8">
            <div class="card-header">
                <h3 class="card-title">Description du poste</h3>
            </div>
            <div class="mt-4 text-muted leading-relaxed whitespace-pre-line">
                <?= escape($offer['description']) ?>
            </div>
        </div>

        <?php if ($offer['requirements']): ?>
            <div class="card mb-8">
                <div class="card-header">
                    <h3 class="card-title">Profil recherché</h3>
                </div>
                <div class="mt-4 text-muted leading-relaxed whitespace-pre-line">
                    <?= escape($offer['requirements']) ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Informations complémentaires</h3>
            </div>
            <div class="grid grid-cols-2 gap-6 mt-4">
                <div>
                    <div class="text-xs text-muted uppercase mb-1">Date de début</div>
                    <div class="text-white"><?= $offer['start_date'] ? formatDate($offer['start_date']) : 'À convenir' ?></div>
                </div>
                <div>
                    <div class="text-xs text-muted uppercase mb-1">Date limite</div>
                    <div class="text-white"><?= formatDate($offer['deadline']) ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-span-1">
        <div class="card mb-8 sticky" style="top: 100px;">
            <div class="card-header mb-6">
                <h3 class="card-title">Postuler</h3>
            </div>
            
            <?php if ($offer['has_applied']): ?>
                <div class="p-4 bg-success-light border border-success rounded-lg text-center mb-4">
                    <div class="text-success font-bold mb-1">✓ Déjà postulé</div>
                    <div class="text-xs text-success opacity-80">Vous avez déjà envoyé votre candidature pour cette offre.</div>
                </div>
                <a href="applications.php" class="btn btn-secondary btn-block">Voir mes candidatures</a>
            <?php elseif ($isExpired): ?>
                <div class="p-4 bg-danger-light border border-danger rounded-lg text-center mb-4">
                    <div class="text-danger font-bold mb-1">Fermé</div>
                    <div class="text-xs text-danger opacity-80">La date limite de candidature est dépassée.</div>
                </div>
                <button disabled class="btn btn-secondary btn-block" style="opacity: 0.5; cursor: not-allowed;">Indisponible</button>
            <?php else: ?>
                <p class="text-sm text-muted mb-6">Prêt à relever le défi ? Envoyez votre profil en un clic.</p>
                <a href="apply.php?id=<?= $offer['id'] ?>" class="btn btn-primary btn-block py-4">Postuler maintenant</a>
                <p class="text-center text-xs text-muted mt-4">Date limite : <?= formatDate($offer['deadline']) ?></p>
            <?php endif; ?>

            <div class="mt-8 pt-8 border-t border-gray-800">
                <h4 class="text-sm font-bold text-white mb-4">À propos de l'entreprise</h4>
                <p class="text-sm text-muted mb-4"><?= escape(truncate($offer['company_description'], 150)) ?></p>
                <?php if ($offer['website']): ?>
                    <a href="<?= escape($offer['website']) ?>" target="_blank" class="text-primary text-sm font-bold hover:underline">Visiter le site web ↗</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
    .col-span-2 { grid-column: span 2 / span 2; }
    .col-span-1 { grid-column: span 1 / span 1; }
    .min-width-300 { min-width: 300px; }
    @media (max-width: 1024px) {
        .col-span-2, .col-span-1 { grid-column: span 3 / span 3; }
    }
</style>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
