<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/icons.php';
require_once __DIR__ . '/../../models/Notification.php';

requireRole(ROLE_RECRUITER);

$userId = getCurrentUserId();
$applicationId = intval($_GET['id'] ?? 0);

if (!$applicationId) {
    setFlashMessage(MSG_ERROR, "Candidature introuvable.");
    redirect(BASE_URL . '/views/recruiter/applications.php');
}

$db = getDB();

$stmt = $db->prepare("
    SELECT a.*, o.title as offer_title, o.location, o.duration_months,
           u.first_name, u.last_name, u.email, u.phone,
           sp.university, sp.field_of_study, sp.academic_level, sp.bio, sp.skills
    FROM applications a
    JOIN offers o ON a.offer_id = o.id
    JOIN users u ON a.student_id = u.id
    LEFT JOIN student_profiles sp ON u.id = sp.user_id
    WHERE a.id = :id AND o.recruiter_id = :recruiter_id
");
$stmt->execute(['id' => $applicationId, 'recruiter_id' => $userId]);
$application = $stmt->fetch();

if (!$application) {
    setFlashMessage(MSG_ERROR, "Candidature introuvable.");
    redirect(BASE_URL . '/views/recruiter/applications.php');
}

// Vérification du statut
if ($application['status'] === STATUS_RECEIVED) {
    $stmt = $db->prepare("UPDATE applications SET status = :status WHERE id = :id");
    $stmt->execute(['status' => STATUS_IN_PROGRESS, 'id' => $applicationId]);
    $application['status'] = STATUS_IN_PROGRESS;

    // Notifier l'étudiant que sa candidature est en cours d'examen
    $notif = new Notification($db);
    $notif->notifyStatusChange($applicationId, STATUS_IN_PROGRESS);
}

// Marquer comme lue par le recruteur si pas encore fait
if (empty($application['recruiter_read_at'])) {
    $stmtR = $db->prepare("UPDATE applications SET recruiter_read_at = NOW() WHERE id = :id");
    $stmtR->execute(['id' => $applicationId]);
    $application['recruiter_read_at'] = date('Y-m-d H:i:s');
}


$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newStatus = sanitizeInput($_POST['status'] ?? '');
    $notes = sanitizeInput($_POST['recruiter_notes'] ?? '');
    
    try {
        $db->beginTransaction();
        $stmt = $db->prepare("UPDATE applications SET status = :status, recruiter_notes = :notes WHERE id = :id");
        $stmt->execute(['status' => $newStatus, 'notes' => $notes, 'id' => $applicationId]);
        
        if ($newStatus !== $application['status']) {
            // Notifier l'étudiant du changement de statut
            $notif = new Notification($db);
            $notif->notifyStatusChange($applicationId, $newStatus);
        }
        $db->commit();
        setFlashMessage(MSG_SUCCESS, "Candidature mise à jour !");
        redirect($_SERVER['PHP_SELF'] . '?id=' . $applicationId);
    } catch (PDOException $e) {
        $db->rollBack();
        $error = "Erreur lors de la mise à jour.";
    }
}

$pageTitle = 'Détail de la candidature';
include __DIR__ . '/../layouts/header.php';
include __DIR__ . '/../layouts/navbar.php';
?>

<div class="mb-8">
    <a href="applications.php" class="text-sm text-muted hover:text-primary mb-4 inline-block">← Retour aux candidatures</a>
    <div class="flex justify-between items-center flex-wrap gap-4">
        <div>
            <h1 class="mb-1"><?= escape($application['first_name'] . ' ' . $application['last_name']) ?></h1>
            <p class="text-muted">Candidature pour l'offre : <span class="text-white font-bold"><?= escape($application['offer_title']) ?></span></p>
        </div>
        <span class="badge <?= $application['status'] === 'accepted' ? 'badge-success' : ($application['status'] === 'rejected' ? 'badge-danger' : 'badge-info') ?>" style="padding: 8px 16px; font-size: 0.9rem;">
            <?= getStatusLabel($application['status']) ?>
        </span>
    </div>
</div>

<div class="grid grid-cols-3 gap-8">
    <div class="col-span-2 space-y-8">
        <div class="card">
            <div class="card-header"><h3 class="card-title">Profil du candidat</h3></div>
            <div class="mt-6 grid grid-cols-2 gap-6">
                <div>
                    <div class="text-xs text-muted uppercase mb-1">Email</div>
                    <div class="text-white font-bold"><?= escape($application['email']) ?></div>
                </div>
                <div>
                    <div class="text-xs text-muted uppercase mb-1">Téléphone</div>
                    <div class="text-white font-bold"><?= escape($application['phone'] ?: 'Non renseigné') ?></div>
                </div>
                <div>
                    <div class="text-xs text-muted uppercase mb-1">Université</div>
                    <div class="text-white"><?= escape($application['university'] ?: 'Non renseigné') ?></div>
                </div>
                <div>
                    <div class="text-xs text-muted uppercase mb-1">Niveau d'études</div>
                    <div class="text-white"><?= escape($application['academic_level'] ?: 'Non renseigné') ?></div>
                </div>
            </div>
            
            <?php if ($application['bio']): ?>
                <div class="mt-8 pt-8 border-t border-gray-800">
                    <div class="text-xs text-muted uppercase mb-2">Présentation</div>
                    <div class="text-sm text-muted leading-relaxed"><?= escape($application['bio']) ?></div>
                </div>
            <?php endif; ?>

            <?php if ($application['skills']): ?>
                <div class="mt-6">
                    <div class="text-xs text-muted uppercase mb-2">Compétences</div>
                    <div class="flex flex-wrap gap-2">
                        <?php foreach (explode(',', $application['skills']) as $skill): ?>
                            <span class="badge btn-secondary" style="font-size: 0.75rem;"><?= escape(trim($skill)) ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="card-header"><h3 class="card-title">Lettre de motivation</h3></div>
            <div class="mt-4 p-6 bg-app border border-gray-800 rounded-lg text-muted leading-relaxed whitespace-pre-line">
                <?= escape($application['cover_letter']) ?>
            </div>
        </div>
    </div>

    <div class="col-span-1 space-y-8">
        <div class="card">
            <div class="card-header mb-6"><h3 class="card-title">Actions & Statut</h3></div>
            <form method="POST">
                <div class="form-group">
                    <label class="form-label">Changer le statut</label>
                    <select name="status" class="form-control">
                        <option value="<?= STATUS_IN_PROGRESS ?>" <?= $application['status'] === STATUS_IN_PROGRESS ? 'selected' : '' ?>>En cours d'examen</option>
                        <option value="<?= STATUS_ACCEPTED ?>" <?= $application['status'] === STATUS_ACCEPTED ? 'selected' : '' ?>>Accepter la candidature</option>
                        <option value="<?= STATUS_REJECTED ?>" <?= $application['status'] === STATUS_REJECTED ? 'selected' : '' ?>>Refuser la candidature</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Notes internes (privées)</label>
                    <textarea name="recruiter_notes" rows="4" class="form-control" placeholder="Vos remarques sur ce candidat..."><?= escape($application['recruiter_notes']) ?></textarea>
                </div>
                <button type="submit" class="btn btn-primary btn-block mt-4">Mettre à jour</button>
            </form>
        </div>

        <div class="card">
            <div class="card-header mb-4"><h3 class="card-title">Documents</h3></div>
            <?php if ($application['cv_path']): ?>
                <a href="<?= ASSETS_URL ?>/uploads/cv/<?= escape($application['cv_path']) ?>" target="_blank" class="flex items-center gap-4 p-4 bg-app border border-gray-800 rounded-lg hover:border-primary transition-colors">
                    <div style="font-size: 1.5rem;">📄</div>
                    <div>
                        <div class="text-sm font-bold text-white">Curriculum Vitae</div>
                        <div class="text-xs text-muted">Ouvrir le document</div>
                    </div>
                </a>
            <?php else: ?>
                <p class="text-xs text-muted">Aucun CV joint.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
    .col-span-2 { grid-column: span 2 / span 2; }
    .col-span-1 { grid-column: span 1 / span 1; }
    @media (max-width: 1024px) {
        .col-span-2, .col-span-1 { grid-column: span 3 / span 3; }
    }
</style>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
