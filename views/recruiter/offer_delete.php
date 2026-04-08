<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/icons.php';

requireRole(ROLE_RECRUITER);

$userId = getCurrentUserId();
$offerId = intval($_GET['id'] ?? 0);

if (!$offerId) {
    setFlashMessage(MSG_ERROR, "Offre introuvable.");
    redirect(BASE_URL . '/views/recruiter/offers.php');
}

$db = getDB();

$stmt = $db->prepare("SELECT id, title FROM offers WHERE id = :id AND recruiter_id = :recruiter_id");
$stmt->execute(['id' => $offerId, 'recruiter_id' => $userId]);
$offer = $stmt->fetch();

if (!$offer) {
    setFlashMessage(MSG_ERROR, "Offre introuvable.");
    redirect(BASE_URL . '/views/recruiter/offers.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $db->beginTransaction();
        $stmt = $db->prepare("DELETE FROM notifications WHERE related_type = 'application' AND related_id IN (SELECT id FROM applications WHERE offer_id = :offer_id)");
        $stmt->execute(['offer_id' => $offerId]);
        $stmt = $db->prepare("DELETE FROM applications WHERE offer_id = :offer_id");
        $stmt->execute(['offer_id' => $offerId]);
        $stmt = $db->prepare("DELETE FROM offers WHERE id = :id AND recruiter_id = :recruiter_id");
        $stmt->execute(['id' => $offerId, 'recruiter_id' => $userId]);
        $db->commit();
        setFlashMessage(MSG_SUCCESS, "Offre supprimée.");
        redirect(BASE_URL . '/views/recruiter/offers.php');
    } catch (PDOException $e) {
        $db->rollBack();
        setFlashMessage(MSG_ERROR, "Erreur lors de la suppression.");
        redirect(BASE_URL . '/views/recruiter/offers.php');
    }
}

$pageTitle = 'Supprimer l\'offre';
include __DIR__ . '/../layouts/header.php';
include __DIR__ . '/../layouts/navbar.php';
?>

<div class="flex items-center justify-center py-12">
    <div class="card max-w-lg w-full">
        <div class="text-center mb-8">
            <div class="text-4xl mb-4">⚠️</div>
            <h1 class="text-2xl font-bold text-white mb-2">Confirmer la suppression</h1>
            <p class="text-muted">Cette action est irréversible.</p>
        </div>

        <div class="p-4 bg-app border border-gray-800 rounded-lg mb-8">
            <div class="text-xs text-muted uppercase mb-1">Offre à supprimer</div>
            <div class="text-white font-bold"><?= escape($offer['title']) ?></div>
        </div>

        <div class="alert alert-danger mb-8">
            <p class="text-sm">En supprimant cette offre, toutes les candidatures associées seront également supprimées de votre espace.</p>
        </div>

        <form method="POST" class="flex flex-col gap-4">
            <button type="submit" class="btn btn-danger py-3">Oui, supprimer définitivement</button>
            <a href="offers.php" class="btn btn-secondary py-3 text-center">Annuler et revenir</a>
        </form>
        
        <p class="text-center text-xs text-muted mt-6">
            Astuce : Vous pouvez aussi simplement <a href="offer_edit.php?id=<?= $offerId ?>" class="text-primary hover:underline">fermer l'offre</a> pour ne plus recevoir de candidatures.
        </p>
    </div>
</div>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
