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

$stmt = $db->prepare("SELECT * FROM offers WHERE id = :id AND recruiter_id = :recruiter_id");
$stmt->execute(['id' => $offerId, 'recruiter_id' => $userId]);
$offer = $stmt->fetch();

if (!$offer) {
    setFlashMessage(MSG_ERROR, "Offre introuvable.");
    redirect(BASE_URL . '/views/recruiter/offers.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitizeInput($_POST['title'] ?? '');
    $description = sanitizeInput($_POST['description'] ?? '');
    $requirements = sanitizeInput($_POST['requirements'] ?? '');
    $location = sanitizeInput($_POST['location'] ?? '');
    $durationMonths = intval($_POST['duration_months'] ?? 0);
    $startDate = sanitizeInput($_POST['start_date'] ?? '');
    $deadline = sanitizeInput($_POST['deadline'] ?? '');
    $salary = sanitizeInput($_POST['salary'] ?? '');
    $status = sanitizeInput($_POST['status'] ?? '');
    
    if (empty($title) || empty($description) || empty($location) || empty($deadline)) {
        $error = "Veuillez remplir tous les champs obligatoires.";
    } else {
        try {
            $stmt = $db->prepare("
                UPDATE offers 
                SET title = :title, description = :description, requirements = :requirements, 
                    location = :location, duration_months = :duration_months, 
                    start_date = :start_date, deadline = :deadline, salary = :salary, status = :status
                WHERE id = :id AND recruiter_id = :recruiter_id
            ");
            $stmt->execute([
                'title' => $title, 'description' => $description, 'requirements' => $requirements,
                'location' => $location, 'duration_months' => $durationMonths,
                'start_date' => $startDate ?: null, 'deadline' => $deadline,
                'salary' => $salary ?: null, 'status' => $status,
                'id' => $offerId, 'recruiter_id' => $userId
            ]);
            setFlashMessage(MSG_SUCCESS, "Offre mise à jour !");
            redirect(BASE_URL . '/views/recruiter/offers.php');
        } catch (PDOException $e) {
            $error = "Erreur lors de la mise à jour.";
        }
    }
}

$pageTitle = 'Modifier l\'offre';
include __DIR__ . '/../layouts/header.php';
include __DIR__ . '/../layouts/navbar.php';
?>

<div class="mb-8">
    <a href="offers.php" class="text-sm text-muted hover:text-primary mb-4 inline-block">← Retour aux offres</a>
    <h1 class="mb-1">Modifier l'offre</h1>
    <p class="text-muted">Mettez à jour les détails de votre annonce de stage.</p>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger mb-6"><?= escape($error) ?></div>
<?php endif; ?>

<form method="POST" action="" class="card">
    <div class="card-header">
        <h3 class="card-title">Détails de l'offre</h3>
    </div>
    
    <div class="mt-6 space-y-6">
        <div class="form-group">
            <label class="form-label">Titre du poste <span class="text-danger">*</span></label>
            <input type="text" name="title" required value="<?= escape($offer['title']) ?>" class="form-control">
        </div>

        <div class="form-group">
            <label class="form-label">Description du stage <span class="text-danger">*</span></label>
            <textarea name="description" rows="8" required class="form-control"><?= escape($offer['description']) ?></textarea>
        </div>

        <div class="form-group">
            <label class="form-label">Profil recherché / Compétences</label>
            <textarea name="requirements" rows="4" class="form-control"><?= escape($offer['requirements']) ?></textarea>
        </div>

        <div class="grid grid-cols-2 gap-6">
            <div class="form-group">
                <label class="form-label">Localisation <span class="text-danger">*</span></label>
                <input type="text" name="location" required value="<?= escape($offer['location']) ?>" class="form-control">
            </div>
            <div class="form-group">
                <label class="form-label">Durée (mois) <span class="text-danger">*</span></label>
                <select name="duration_months" required class="form-control">
                    <?php for ($i = 1; $i <= 12; $i++): ?>
                        <option value="<?= $i ?>" <?= $offer['duration_months'] == $i ? 'selected' : '' ?>><?= $i ?> mois</option>
                    <?php endfor; ?>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-6">
            <div class="form-group">
                <label class="form-label">Date de début souhaitée</label>
                <input type="date" name="start_date" value="<?= escape($offer['start_date']) ?>" class="form-control">
            </div>
            <div class="form-group">
                <label class="form-label">Date limite de candidature <span class="text-danger">*</span></label>
                <input type="date" name="deadline" required value="<?= escape($offer['deadline']) ?>" class="form-control">
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">Rémunération / Gratification</label>
            <input type="text" name="salary" value="<?= escape($offer['salary']) ?>" class="form-control">
        </div>

        <div class="form-group">
            <label class="form-label">Statut de publication</label>
            <div class="flex gap-6 mt-2">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="radio" name="status" value="<?= OFFER_ACTIVE ?>" <?= $offer['status'] === OFFER_ACTIVE ? 'checked' : '' ?>>
                    <span class="text-sm">Active</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="radio" name="status" value="<?= OFFER_DRAFT ?>" <?= $offer['status'] === OFFER_DRAFT ? 'checked' : '' ?>>
                    <span class="text-sm">Brouillon</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="radio" name="status" value="<?= OFFER_CLOSED ?>" <?= $offer['status'] === OFFER_CLOSED ? 'checked' : '' ?>>
                    <span class="text-sm">Fermée</span>
                </label>
            </div>
        </div>

        <div class="flex justify-end gap-4 pt-6 border-t border-gray-800">
            <a href="offers.php" class="btn btn-secondary">Annuler</a>
            <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
        </div>
    </div>
</form>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
