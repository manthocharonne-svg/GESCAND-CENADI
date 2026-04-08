<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/icons.php';
require_once __DIR__ . '/../../models/Notification.php';

requireRole(ROLE_STUDENT);

$userId = getCurrentUserId();
$offerId = intval($_GET['id'] ?? 0);

if (!$offerId) {
    setFlashMessage(MSG_ERROR, "Offre introuvable.");
    redirect(BASE_URL . '/views/student/offers.php');
}

$db = getDB();

$stmt = $db->prepare("SELECT o.*, r.company_name FROM offers o JOIN users u ON o.recruiter_id = u.id JOIN recruiter_profiles r ON u.id = r.user_id WHERE o.id = :offer_id");
$stmt->execute(['offer_id' => $offerId]);
$offer = $stmt->fetch();

if (!$offer || $offer['status'] !== OFFER_ACTIVE || isPastDate($offer['deadline'])) {
    setFlashMessage(MSG_ERROR, "Cette offre n'est plus disponible.");
    redirect(BASE_URL . '/views/student/offers.php');
}

$stmt = $db->prepare("SELECT * FROM student_profiles WHERE user_id = :user_id");
$stmt->execute(['user_id' => $userId]);
$profile = $stmt->fetch();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $coverLetter = sanitizeInput($_POST['cover_letter'] ?? '');
    $useProfileCV = isset($_POST['use_profile_cv']);
    
    if (empty($coverLetter)) {
        $error = "La lettre de motivation est obligatoire.";
    } else {
        $cvPath = null;
        if ($useProfileCV && $profile['cv_path']) {
            $cvPath = $profile['cv_path'];
        } elseif (isset($_FILES['cv']) && $_FILES['cv']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['cv'];
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'app_cv_' . $userId . '_' . time() . '.' . $extension;
            if (move_uploaded_file($file['tmp_name'], CV_PATH . '/' . $filename)) {
                $cvPath = $filename;
            }
        }
        
        if ($cvPath) {
            try {
                $db->beginTransaction();
                $stmt = $db->prepare("INSERT INTO applications (offer_id, student_id, status, cover_letter, cv_path) VALUES (:offer_id, :student_id, :status, :cover_letter, :cv_path)");
                $stmt->execute(['offer_id' => $offerId, 'student_id' => $userId, 'status' => STATUS_RECEIVED, 'cover_letter' => $coverLetter, 'cv_path' => $cvPath]);
                
                $appId = $db->lastInsertId();
                // Notifier le recruteur CENADI
                $notif = new Notification($db);
                $notif->notifyNewApplication($appId);

                // Notifier l'étudiant que sa candidature a été reçue
                $notif->notifyStatusChange($appId, STATUS_RECEIVED);
                
                $db->commit();
                setFlashMessage(MSG_SUCCESS, "Candidature envoyée !");
                redirect(BASE_URL . '/views/student/applications.php');
            } catch (PDOException $e) {
                $db->rollBack();
                $error = "Erreur lors de l'envoi.";
            }
        } else {
            $error = "Veuillez fournir un CV.";
        }
    }
}

$pageTitle = 'Postuler';
include __DIR__ . '/../layouts/header.php';
include __DIR__ . '/../layouts/navbar.php';
?>

<div class="mb-8">
    <a href="offer_detail.php?id=<?= $offerId ?>" class="text-sm text-muted hover:text-primary mb-4 inline-block">← Retour à l'offre</a>
    <h1 class="mb-1">Postuler à l'offre</h1>
    <p class="text-muted"><?= escape($offer['title']) ?> chez <span class="text-white font-bold"><?= escape($offer['company_name']) ?></span></p>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger mb-6"><?= escape($error) ?></div>
<?php endif; ?>

<form method="POST" action="" enctype="multipart/form-data" class="grid grid-cols-3 gap-8">
    <div class="col-span-2">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Lettre de motivation</h3>
            </div>
            <div class="mt-4">
                <textarea name="cover_letter" rows="15" required class="form-control" placeholder="Madame, Monsieur, ..."><?= escape($_POST['cover_letter'] ?? '') ?></textarea>
                <p class="text-xs text-muted mt-2">Personnalisez votre message pour augmenter vos chances.</p>
            </div>
        </div>
    </div>

    <div class="col-span-1">
        <div class="card mb-6">
            <div class="card-header">
                <h3 class="card-title">Votre CV</h3>
            </div>
            <div class="mt-4">
                <?php if ($profile['cv_path']): ?>
                    <label class="flex items-center gap-3 p-3 bg-app border border-gray-800 rounded-md cursor-pointer mb-4">
                        <input type="checkbox" name="use_profile_cv" value="1" checked>
                        <span class="text-sm">Utiliser le CV du profil</span>
                    </label>
                    <div class="text-center text-xs text-muted mb-4">— OU —</div>
                <?php endif; ?>
                
                <div class="form-group">
                    <label class="form-label">Télécharger un nouveau CV</label>
                    <input type="file" name="cv" accept=".pdf,.doc,.docx" class="form-control text-xs">
                    <p class="text-xs text-muted mt-1">PDF, DOC, DOCX (Max 5Mo)</p>
                </div>
            </div>
        </div>

        <div class="card">
            <h3 class="text-sm font-bold text-white mb-4">Prêt à envoyer ?</h3>
            <p class="text-xs text-muted mb-6">En cliquant sur le bouton ci-dessous, votre profil complet sera transmis au recruteur.</p>
            <button type="submit" class="btn btn-primary btn-block py-3">Envoyer ma candidature</button>
            <a href="offer_detail.php?id=<?= $offerId ?>" class="btn btn-secondary btn-block mt-2">Annuler</a>
        </div>
    </div>
</form>

<style>
    .col-span-2 { grid-column: span 2 / span 2; }
    .col-span-1 { grid-column: span 1 / span 1; }
    @media (max-width: 1024px) {
        .col-span-2, .col-span-1 { grid-column: span 3 / span 3; }
    }
</style>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
