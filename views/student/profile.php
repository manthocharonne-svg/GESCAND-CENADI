<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/icons.php';

requireRole(ROLE_STUDENT);

$userId = getCurrentUserId();
$db = getDB();

$stmt = $db->prepare("
    SELECT u.*, sp.*
    FROM users u
    LEFT JOIN student_profiles sp ON u.id = sp.user_id
    WHERE u.id = :user_id
");
$stmt->execute(['user_id' => $userId]);
$user = $stmt->fetch();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        $firstName = sanitizeInput($_POST['first_name'] ?? '');
        $lastName = sanitizeInput($_POST['last_name'] ?? '');
        $phone = sanitizeInput($_POST['phone'] ?? '');
        $university = sanitizeInput($_POST['university'] ?? '');
        $fieldOfStudy = sanitizeInput($_POST['field_of_study'] ?? '');
        $academicLevel = sanitizeInput($_POST['academic_level'] ?? '');
        $bio = sanitizeInput($_POST['bio'] ?? '');
        $skills = sanitizeInput($_POST['skills'] ?? '');
        
        try {
            $db->beginTransaction();
            $stmt = $db->prepare("UPDATE users SET first_name = :first_name, last_name = :last_name, phone = :phone WHERE id = :user_id");
            $stmt->execute(['first_name' => $firstName, 'last_name' => $lastName, 'phone' => $phone, 'user_id' => $userId]);
            
            $stmt = $db->prepare("UPDATE student_profiles SET university = :university, field_of_study = :field_of_study, academic_level = :academic_level, bio = :bio, skills = :skills WHERE user_id = :user_id");
            $stmt->execute(['university' => $university, 'field_of_study' => $fieldOfStudy, 'academic_level' => $academicLevel, 'bio' => $bio, 'skills' => $skills, 'user_id' => $userId]);
            
            $db->commit();
            $_SESSION['user_name'] = $firstName . ' ' . $lastName;
            setFlashMessage(MSG_SUCCESS, "Profil mis à jour avec succès !");
            redirect($_SERVER['PHP_SELF']);
        } catch (PDOException $e) {
            $db->rollBack();
            $error = "Erreur lors de la mise à jour.";
        }
    }
    elseif ($action === 'upload_cv' || $action === 'upload_cover_letter') {
        $fileKey = ($action === 'upload_cv') ? 'cv' : 'cover_letter';
        $pathConst = ($action === 'upload_cv') ? CV_PATH : COVER_LETTER_PATH;
        $dbField = ($action === 'upload_cv') ? 'cv_path' : 'cover_letter_path';
        
        if (isset($_FILES[$fileKey]) && $_FILES[$fileKey]['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES[$fileKey];
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = $fileKey . '_' . $userId . '_' . time() . '.' . $extension;
            
            if (!is_dir($pathConst)) mkdir($pathConst, 0755, true);
            
            if (move_uploaded_file($file['tmp_name'], $pathConst . '/' . $filename)) {
                $stmt = $db->prepare("UPDATE student_profiles SET $dbField = :filename WHERE user_id = :user_id");
                $stmt->execute(['filename' => $filename, 'user_id' => $userId]);
                setFlashMessage(MSG_SUCCESS, "Document uploadé !");
                redirect($_SERVER['PHP_SELF']);
            }
        }
    }
}

$pageTitle = 'Mon profil';
include __DIR__ . '/../layouts/header.php';
include __DIR__ . '/../layouts/navbar.php';
?>

<div class="mb-8">
    <h1 class="mb-1">Mon profil</h1>
    <p class="text-muted">Gérez vos informations personnelles et vos documents de candidature.</p>
</div>

<div class="grid grid-cols-3 gap-8">
    <div class="col-span-2">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Informations personnelles</h3>
            </div>
            <form method="POST" action="" class="mt-4">
                <input type="hidden" name="action" value="update_profile">
                <div class="grid grid-cols-2 gap-4">
                    <div class="form-group">
                        <label class="form-label">Prénom</label>
                        <input type="text" name="first_name" required value="<?= escape($user['first_name']) ?>" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nom</label>
                        <input type="text" name="last_name" required value="<?= escape($user['last_name']) ?>" class="form-control">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div class="form-group">
                        <label class="form-label">Email (non modifiable)</label>
                        <input type="email" value="<?= escape($user['email']) ?>" disabled class="form-control" style="opacity: 0.6;">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Téléphone</label>
                        <input type="text" name="phone" value="<?= escape($user['phone']) ?>" class="form-control">
                    </div>
                </div>
                
                <div class="section-title mt-6"><span>🎓</span> Académique</div>
                <div class="form-group">
                    <label class="form-label">Université / École</label>
                    <input type="text" name="university" value="<?= escape($user['university']) ?>" class="form-control">
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div class="form-group">
                        <label class="form-label">Filière</label>
                        <input type="text" name="field_of_study" value="<?= escape($user['field_of_study']) ?>" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Niveau</label>
                        <select name="academic_level" class="form-control">
                            <option value="BTS1" <?= $user['academic_level'] == 'BTS1' ? 'selected' : '' ?>>BTS1</option>
                            <option value="BTS2" <?= $user['academic_level'] == 'BTS2' ? 'selected' : '' ?>>BTS2</option>
                            <option value="licence" <?= $user['academic_level'] == 'licence' ? 'selected' : '' ?>>Licence </option>
                            <option value="master1" <?= $user['academic_level'] == 'master1' ? 'selected' : '' ?>>Master 1</option>
                            <option value="master2" <?= $user['academic_level'] == 'master2' ? 'selected' : '' ?>>Master 2</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Bio / Présentation</label>
                    <textarea name="bio" rows="4" class="form-control"><?= escape($user['bio']) ?></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Compétences (séparées par des virgules)</label>
                    <input type="text" name="skills" value="<?= escape($user['skills']) ?>" class="form-control" placeholder="PHP, Design, Gestion de projet...">
                </div>

                <div class="flex justify-end mt-6">
                    <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-span-1">
        <div class="card mb-6">
            <div class="card-header">
                <h3 class="card-title">Documents</h3>
            </div>
            <div class="mt-4">
                <div class="mb-6">
                    <label class="form-label">Curriculum Vitae (CV)</label>
                    <?php if ($user['cv_path']): ?>
                        <div class="p-3 bg-app border border-gray-800 rounded-md flex justify-between items-center mb-2">
                            <span class="text-xs text-muted">📄 CV_actuel.pdf</span>
                            <a href="<?= ASSETS_URL ?>/uploads/cv/<?= $user['cv_path'] ?>" target="_blank" class="text-primary text-xs font-bold">Voir</a>
                        </div>
                    <?php endif; ?>
                    <form method="POST" action="" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="upload_cv">
                        <input type="file" name="cv" class="form-control text-xs mb-2">
                        <button type="submit" class="btn btn-secondary btn-sm btn-block">Mettre à jour le CV</button>
                    </form>
                </div>

                <div>
                    <label class="form-label">Lettre de motivation</label>
                    <?php if ($user['cover_letter_path']): ?>
                        <div class="p-3 bg-app border border-gray-800 rounded-md flex justify-between items-center mb-2">
                            <span class="text-xs text-muted">📄 LM_actuelle.pdf</span>
                            <a href="<?= ASSETS_URL ?>/uploads/cover_letters/<?= $user['cover_letter_path'] ?>" target="_blank" class="text-primary text-xs font-bold">Voir</a>
                        </div>
                    <?php endif; ?>
                    <form method="POST" action="" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="upload_cover_letter">
                        <input type="file" name="cover_letter" class="form-control text-xs mb-2">
                        <button type="submit" class="btn btn-secondary btn-sm btn-block">Mettre à jour la lettre</button>
                    </form>
                </div>
            </div>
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
