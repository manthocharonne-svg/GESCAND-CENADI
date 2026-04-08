<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/icons.php';
require_once __DIR__ . '/../../includes/upload.php';

requireRole(ROLE_RECRUITER);

$userId = getCurrentUserId();
$db = getDB();
$error = '';
$success = '';

// Récupérer les informations du profil
$stmt = $db->prepare("
    SELECT u.email, u.first_name, u.last_name, u.phone,
           rp.company_name, rp.company_address, rp.company_description, rp.website, rp.logo_path
    FROM users u
    JOIN recruiter_profiles rp ON u.id = rp.user_id
    WHERE u.id = :user_id
");
$stmt->execute(['user_id' => $userId]);
$profile = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $companyName = sanitizeInput($_POST['company_name'] ?? '');
    $companyAddress = sanitizeInput($_POST['company_address'] ?? '');
    $companyDescription = sanitizeInput($_POST['company_description'] ?? '');
    $website = sanitizeInput($_POST['website'] ?? '');
    
    if (empty($companyName)) {
        $error = "Le nom de l'entreprise est obligatoire.";
    } else {
        try {
            $db->beginTransaction();
            
            // Mise à jour des infos texte
            $stmt = $db->prepare("
                UPDATE recruiter_profiles 
                SET company_name = :name, 
                    company_address = :address, 
                    company_description = :description, 
                    website = :website
                WHERE user_id = :user_id
            ");
            $stmt->execute([
                'name' => $companyName,
                'address' => $companyAddress,
                'description' => $companyDescription,
                'website' => $website,
                'user_id' => $userId
            ]);
            
            // Gestion de l'upload du logo
            if (isset($_FILES['logo']) && $_FILES['logo']['error'] !== UPLOAD_ERR_NO_FILE) {
                $upload = uploadLogo($_FILES['logo'], $userId);
                
                if ($upload['success']) {
                    // Supprimer l'ancien logo si existant
                    if (!empty($profile['logo_path'])) {
                        deleteUploadedFile($profile['logo_path'], 'logo');
                    }
                    
                    // Mettre à jour le chemin en BDD
                    $stmt = $db->prepare("UPDATE recruiter_profiles SET logo_path = :logo WHERE user_id = :user_id");
                    $stmt->execute(['logo' => $upload['filename'], 'user_id' => $userId]);
                    $profile['logo_path'] = $upload['filename'];
                } else {
                    $error = $upload['message'];
                }
            }
            
            if (empty($error)) {
                $db->commit();
                $success = "Profil mis à jour avec succès.";
                // Rafraîchir les données
                $profile['company_name'] = $companyName;
                $profile['company_address'] = $companyAddress;
                $profile['company_description'] = $companyDescription;
                $profile['website'] = $website;
            } else {
                $db->rollBack();
            }
        } catch (Exception $e) {
            $db->rollBack();
            $error = "Une erreur est survenue lors de la mise à jour.";
        }
    }
}

$pageTitle = 'Mon Profil Entreprise';
include __DIR__ . '/../layouts/header.php';
include __DIR__ . '/../layouts/navbar.php';
?>

<div class="max-w-4xl mx-auto">
    <div class="flex justify-between items-center mb-8">
        <div>
            <h1>Profil Entreprise</h1>
            <p class="text-muted">Gérez les informations de votre entreprise et votre logo.</p>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger mb-6"><?= escape($error) ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success mb-6"><?= escape($success) ?></div>
    <?php endif; ?>

    <form method="POST" action="" enctype="multipart/form-data" class="grid grid-cols-3 gap-8">
        <!-- Sidebar: Logo -->
        <div class="col-span-1">
            <div class="card text-center">
                <div class="mb-6">
                    <div class="avatar mx-auto mb-4" style="width: 120px; height: 120px; font-size: 3rem; background: var(--bg-app); border: 2px dashed var(--gray-700);">
                        <?php if (!empty($profile['logo_path'])): ?>
                            <img src="<?= UPLOADS_URL ?>/logos/<?= $profile['logo_path'] ?>" alt="Logo" style="width: 100%; height: 100%; object-fit: contain;">
                        <?php else: ?>
                            <span style="color: var(--gray-700);">🏢</span>
                        <?php endif; ?>
                    </div>
                    <label class="btn btn-secondary btn-sm btn-block cursor-pointer">
                        Choisir un logo
                        <input type="file" name="logo" class="hidden" accept="image/*" onchange="this.form.submit()">
                    </label>
                    <p class="text-xs text-muted mt-3">Format JPG, PNG. Max 2Mo.</p>
                </div>
                <hr class="border-gray-800 mb-6">
                <div class="text-left">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-muted mb-2">Contact</h4>
                    <p class="text-sm mb-1"><strong><?= escape($profile['first_name'] . ' ' . $profile['last_name']) ?></strong></p>
                    <p class="text-sm text-muted mb-1"><?= escape($profile['email']) ?></p>
                    <p class="text-sm text-muted"><?= escape($profile['phone']) ?></p>
                </div>
            </div>
        </div>

        <!-- Main Info -->
        <div class="col-span-2">
            <div class="card">
                <div class="form-group">
                    <label class="form-label">Nom de l'entreprise</label>
                    <input type="text" name="company_name" required class="form-control" value="<?= escape($profile['company_name']) ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">Site Web</label>
                    <input type="url" name="website" class="form-control" placeholder="https://..." value="<?= escape($profile['website']) ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">Adresse du siège</label>
                    <input type="text" name="company_address" class="form-control" value="<?= escape($profile['company_address']) ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">Description de l'entreprise</label>
                    <textarea name="company_description" class="form-control" rows="6"><?= escape($profile['company_description']) ?></textarea>
                </div>

                <div class="mt-8 pt-6 border-top border-gray-800">
                    <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
                </div>
            </div>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
