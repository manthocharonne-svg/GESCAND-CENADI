<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/icons.php';
require_once __DIR__ . '/../../models/Notification.php';

requireRole(ROLE_RECRUITER);

$userId = getCurrentUserId();
$db = getDB();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitizeInput($_POST['title'] ?? '');
    $description = sanitizeInput($_POST['description'] ?? '');
    $requirements = sanitizeInput($_POST['requirements'] ?? '');
    $domain = sanitizeInput($_POST['domain'] ?? '');
    $location = sanitizeInput($_POST['location'] ?? '');
    $durationMonths = intval($_POST['duration_months'] ?? 0);
    $startDate = sanitizeInput($_POST['start_date'] ?? '');
    $deadline = sanitizeInput($_POST['deadline'] ?? '');
    $salary = sanitizeInput($_POST['salary'] ?? '');
    $status = sanitizeInput($_POST['status'] ?? OFFER_DRAFT);
    
    if (empty($title) || empty($description) || empty($location) || empty($deadline)) {
        $error = "Veuillez remplir tous les champs obligatoires.";
    } else {
        try {
            $stmt = $db->prepare("
                INSERT INTO offers (recruiter_id, title, description, requirements, domain, location, 
                                   duration_months, start_date, deadline, salary, status)
                VALUES (:recruiter_id, :title, :description, :requirements, :domain, :location,
                        :duration_months, :start_date, :deadline, :salary, :status)
            ");
            $stmt->execute([
                'recruiter_id'   => $userId,
                'title'          => $title,
                'description'    => $description,
                'requirements'   => $requirements,
                'domain'         => $domain,
                'location'       => $location,
                'duration_months'=> $durationMonths,
                'start_date'     => $startDate ?: null,
                'deadline'       => $deadline,
                'salary'         => $salary ?: null,
                'status'         => $status
            ]);
            $offerId = (int)$db->lastInsertId();

            // Notifier tous les étudiants si l'offre est active
            if ($status === OFFER_ACTIVE) {
                $notif = new Notification($db);
                $notif->notifyNewOffer($offerId);
            }

            setFlashMessage(MSG_SUCCESS, "Offre créée avec succès !");
            redirect(BASE_URL . '/views/recruiter/offers.php');
        } catch (PDOException $e) {
            $error = "Erreur lors de la création.";
        }
    }
}

$pageTitle = 'Créer une offre';
include __DIR__ . '/../layouts/header.php';
include __DIR__ . '/../layouts/navbar.php';
?>

<div class="mb-8">
    <a href="offers.php" class="text-sm text-muted hover:text-primary mb-4 inline-block">← Retour aux offres</a>
    <h1 class="mb-1">Créer une offre de stage</h1>
    <p class="text-muted">Publiez une nouvelle opportunité pour attirer les meilleurs talents.</p>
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
            <input type="text" name="title" required placeholder="Ex: Stage Développeur Web PHP" value="<?= escape($_POST['title'] ?? '') ?>" class="form-control">
        </div>

        <div class="form-group">
            <label class="form-label">Description du stage <span class="text-danger">*</span></label>
            <textarea name="description" rows="6" required placeholder="Missions, contexte, objectifs..." class="form-control"><?= escape($_POST['description'] ?? '') ?></textarea>
        </div>

        <div class="form-group">
            <label class="form-label">Profil recherché / Compétences</label>
            <textarea name="requirements" rows="4" placeholder="Compétences techniques, savoir-être..." class="form-control"><?= escape($_POST['requirements'] ?? '') ?></textarea>
        </div>

        <div class="grid grid-cols-2 gap-6">
            <div class="form-group">
                <label class="form-label">Localisation <span class="text-danger">*</span></label>
                <input type="text" name="location" required placeholder="Ex: Yaoundé, CENADI" value="<?= escape($_POST['location'] ?? 'Douala, CENADI') ?>" class="form-control">
            </div>
            <div class="form-group">
                <label class="form-label">Domaine</label>
                <select name="domain" class="form-control">
                    <option value="">-- Sélectionner --</option>
                    <?php foreach (['Informatique','Systèmes d\'Information','Réseaux','Administration','Finance','Marketing','Ingénierie','Autre'] as $d): ?>
                    <option value="<?= escape($d) ?>" <?= ($_POST['domain'] ?? '') === $d ? 'selected' : '' ?>><?= escape($d) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
            <div class="form-group">
                <label class="form-label">Durée (mois) <span class="text-danger">*</span></label>
                <select name="duration_months" required class="form-control">
                    <?php for ($i = 1; $i <= 12; $i++): ?>
                        <option value="<?= $i ?>" <?= (($_POST['duration_months'] ?? '') == $i) ? 'selected' : '' ?>><?= $i ?> mois</option>
                    <?php endfor; ?>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-6">
            <div class="form-group">
                <label class="form-label">Date de début souhaitée</label>
                <input type="date" name="start_date" min="<?= date('Y-m-d') ?>" value="<?= escape($_POST['start_date'] ?? '') ?>" class="form-control">
            </div>
            <div class="form-group">
                <label class="form-label">Date limite de candidature <span class="text-danger">*</span></label>
                <input type="date" name="deadline" required min="<?= date('Y-m-d') ?>" value="<?= escape($_POST['deadline'] ?? '') ?>" class="form-control">
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">Rémunération / Gratification</label>
            <input type="text" name="salary" placeholder="Ex: 100 000 FCFA/mois ou Non rémunéré" value="<?= escape($_POST['salary'] ?? '') ?>" class="form-control">
        </div>

        <div class="form-group">
            <label class="form-label">Statut de publication</label>
            <div class="flex gap-6 mt-2">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="radio" name="status" value="<?= OFFER_ACTIVE ?>" checked>
                    <span class="text-sm">Publier immédiatement</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="radio" name="status" value="<?= OFFER_DRAFT ?>">
                    <span class="text-sm">Enregistrer en brouillon</span>
                </label>
            </div>
        </div>

        <div class="flex justify-end gap-4 pt-6 border-t border-gray-800">
            <a href="offers.php" class="btn btn-secondary">Annuler</a>
            <button type="submit" class="btn btn-primary">Créer l'offre</button>
        </div>
    </div>
</form>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
