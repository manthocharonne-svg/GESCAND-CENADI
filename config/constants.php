<?php
/**
 * Constantes de l'application
 */

// Chemins de l'application
define('ROOT_PATH', dirname(__DIR__));
define('PUBLIC_PATH', ROOT_PATH . '/public');
define('UPLOAD_PATH', PUBLIC_PATH . '/uploads');
define('CV_PATH', UPLOAD_PATH . '/cv');
define('COVER_LETTER_PATH', UPLOAD_PATH . '/cover_letters');
define('LOGO_PATH', UPLOAD_PATH . '/logos');

// URLs de base
// Détection dynamique de l'URL de base pour assurer la portabilité
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
$host = $_SERVER['HTTP_HOST'];
$scriptName = $_SERVER['SCRIPT_NAME'];
$baseDir = str_replace('\\', '/', dirname($scriptName));
// Si on est à la racine ou dans un sous-dossier, on nettoie le chemin
$baseDir = ($baseDir === '/' || $baseDir === '\\') ? '' : $baseDir;
// Si le script actuel est dans un sous-dossier de l'application (ex: views/...), on remonte à la racine
if (strpos($baseDir, '/views') !== false) {
    $baseDir = substr($baseDir, 0, strpos($baseDir, '/views'));
} elseif (strpos($baseDir, '/public') !== false) {
    $baseDir = substr($baseDir, 0, strpos($baseDir, '/public'));
}

define('BASE_URL', $protocol . "://" . $host . $baseDir);
define('ASSETS_URL', BASE_URL . '/public');
define('UPLOADS_URL', ASSETS_URL . '/uploads');

// Configuration des uploads
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5 MB
define('ALLOWED_CV_TYPES', ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']);
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/jpg']);

// Rôles utilisateurs
define('ROLE_ADMIN', 'admin');
define('ROLE_STUDENT', 'student');
define('ROLE_RECRUITER', 'recruiter');

// Statuts des candidatures
define('STATUS_RECEIVED', 'received');
define('STATUS_IN_PROGRESS', 'in_progress');
define('STATUS_ACCEPTED', 'accepted');
define('STATUS_REJECTED', 'rejected');

// Statuts des offres
define('OFFER_ACTIVE', 'active');
define('OFFER_CLOSED', 'closed');
define('OFFER_DRAFT', 'draft');

// Pagination
define('ITEMS_PER_PAGE', 10);

// Messages
define('MSG_SUCCESS', 'success');
define('MSG_ERROR', 'error');
define('MSG_WARNING', 'warning');
define('MSG_INFO', 'info');

// Configuration de session
define('SESSION_LIFETIME', 3600 * 2); // 2 heures

// Niveaux académiques
define('ACADEMIC_LEVELS', [
    'BTS1' => 'BTS1',
    'BTS2' => 'BTS2',
    'licence' => 'Licence ',
    'master1' => 'Master 1',
    'master2' => 'Master 2'
]);

// Statuts avec labels français
define('APPLICATION_STATUSES', [
    STATUS_RECEIVED => 'Reçu',
    STATUS_IN_PROGRESS => 'En cours',
    STATUS_ACCEPTED => 'Accepté',
    STATUS_REJECTED => 'Refusé'
]);

define('OFFER_STATUSES', [
    OFFER_ACTIVE => 'Active',
    OFFER_CLOSED => 'Fermée',
    OFFER_DRAFT => 'Brouillon'
]);