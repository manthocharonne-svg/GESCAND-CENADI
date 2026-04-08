<?php
/**
 * Fonctions de gestion sécurisée des uploads de fichiers
 */

/**
 * Valide un fichier uploadé
 * @param array $file Le fichier $_FILES['fieldname']
 * @param array $allowedTypes Types MIME autorisés
 * @param int $maxSize Taille maximale en bytes
 * @return array ['success' => bool, 'message' => string]
 */
function validateUploadedFile($file, $allowedTypes, $maxSize = MAX_FILE_SIZE) {
    // Vérifier qu'il y a bien un fichier
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['success' => false, 'message' => 'Aucun fichier sélectionné.'];
    }
    
    // Vérifier les erreurs d'upload
    if ($file['error'] !== UPLOAD_ERR_OK) {
        switch ($file['error']) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                return ['success' => false, 'message' => 'Le fichier est trop volumineux.'];
            case UPLOAD_ERR_PARTIAL:
                return ['success' => false, 'message' => 'Le fichier n\'a été que partiellement téléchargé.'];
            case UPLOAD_ERR_NO_TMP_DIR:
                return ['success' => false, 'message' => 'Dossier temporaire manquant.'];
            case UPLOAD_ERR_CANT_WRITE:
                return ['success' => false, 'message' => 'Erreur d\'écriture sur le disque.'];
            default:
                return ['success' => false, 'message' => 'Erreur lors de l\'upload.'];
        }
    }
    
    // Vérifier la taille
    if ($file['size'] > $maxSize) {
        return ['success' => false, 'message' => 'Le fichier est trop volumineux. Taille maximale: ' . formatBytes($maxSize)];
    }
    
    // Vérifier le type MIME réel du fichier
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mimeType, $allowedTypes)) {
        return ['success' => false, 'message' => 'Type de fichier non autorisé.'];
    }
    
    return ['success' => true, 'message' => 'Fichier valide.'];
}

/**
 * Upload un CV
 * @param array $file Le fichier $_FILES['cv']
 * @param int $userId ID de l'utilisateur
 * @param string $prefix Préfixe du nom de fichier
 * @return array ['success' => bool, 'filename' => string|null, 'message' => string]
 */
function uploadCV($file, $userId, $prefix = 'cv') {
    // Valider le fichier
    $validation = validateUploadedFile($file, ALLOWED_CV_TYPES);
    if (!$validation['success']) {
        return $validation;
    }
    
    // Créer le dossier s'il n'existe pas
    if (!is_dir(CV_PATH)) {
        if (!mkdir(CV_PATH, 0755, true)) {
            return ['success' => false, 'filename' => null, 'message' => 'Impossible de créer le dossier de destination.'];
        }
    }
    
    // Générer un nom de fichier unique et sécurisé
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $filename = $prefix . '_' . $userId . '_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
    $destination = CV_PATH . '/' . $filename;
    
    // Déplacer le fichier
    if (move_uploaded_file($file['tmp_name'], $destination)) {
        // Définir les permissions
        chmod($destination, 0644);
        return ['success' => true, 'filename' => $filename, 'message' => 'Fichier uploadé avec succès.'];
    } else {
        return ['success' => false, 'filename' => null, 'message' => 'Erreur lors de l\'enregistrement du fichier.'];
    }
}

/**
 * Upload une lettre de motivation
 * @param array $file Le fichier $_FILES['cover_letter']
 * @param int $userId ID de l'utilisateur
 * @return array ['success' => bool, 'filename' => string|null, 'message' => string]
 */
function uploadCoverLetter($file, $userId) {
    // Valider le fichier
    $validation = validateUploadedFile($file, ALLOWED_CV_TYPES);
    if (!$validation['success']) {
        return $validation;
    }
    
    // Créer le dossier s'il n'existe pas
    if (!is_dir(COVER_LETTER_PATH)) {
        if (!mkdir(COVER_LETTER_PATH, 0755, true)) {
            return ['success' => false, 'filename' => null, 'message' => 'Impossible de créer le dossier de destination.'];
        }
    }
    
    // Générer un nom de fichier unique et sécurisé
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $filename = 'cover_letter_' . $userId . '_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
    $destination = COVER_LETTER_PATH . '/' . $filename;
    
    // Déplacer le fichier
    if (move_uploaded_file($file['tmp_name'], $destination)) {
        chmod($destination, 0644);
        return ['success' => true, 'filename' => $filename, 'message' => 'Fichier uploadé avec succès.'];
    } else {
        return ['success' => false, 'filename' => null, 'message' => 'Erreur lors de l\'enregistrement du fichier.'];
    }
}

/**
 * Upload un logo d'entreprise
 * @param array $file Le fichier $_FILES['logo']
 * @param int $userId ID de l'utilisateur
 * @return array ['success' => bool, 'filename' => string|null, 'message' => string]
 */
function uploadLogo($file, $userId) {
    // Valider le fichier
    $validation = validateUploadedFile($file, ALLOWED_IMAGE_TYPES, 2 * 1024 * 1024); // Max 2MB pour les images
    if (!$validation['success']) {
        return $validation;
    }
    
    // Créer le dossier s'il n'existe pas
    if (!is_dir(LOGO_PATH)) {
        if (!mkdir(LOGO_PATH, 0755, true)) {
            return ['success' => false, 'filename' => null, 'message' => 'Impossible de créer le dossier de destination.'];
        }
    }
    
    // Générer un nom de fichier unique et sécurisé
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $filename = 'logo_' . $userId . '_' . time() . '.' . $extension;
    $destination = LOGO_PATH . '/' . $filename;
    
    // Déplacer le fichier
    if (move_uploaded_file($file['tmp_name'], $destination)) {
        chmod($destination, 0644);
        
        // Optionnel: Redimensionner l'image
        if(function_exists('imagecreatefromjpeg') && function_exists('imagecreatetruecolor')){
            resizeImage($destination, 300, 300);
        }
        
        return ['success' => true, 'filename' => $filename, 'message' => 'Logo uploadé avec succès.'];
    } else {
        return ['success' => false, 'filename' => null, 'message' => 'Erreur lors de l\'enregistrement du fichier.'];
    }
}

/**
 * Supprime un fichier uploadé
 * @param string $filename Nom du fichier
 * @param string $type Type de fichier ('cv', 'cover_letter', 'logo')
 * @return bool
 */
function deleteUploadedFile($filename, $type = 'cv') {
    if (empty($filename)) {
        return false;
    }
    
    $paths = [
        'cv' => CV_PATH,
        'cover_letter' => COVER_LETTER_PATH,
        'logo' => LOGO_PATH
    ];
    
    $path = $paths[$type] ?? CV_PATH;
    $filepath = $path . '/' . $filename;
    
    if (file_exists($filepath)) {
        return unlink($filepath);
    }
    
    return false;
}

/**
 * Redimensionne une image
 * @param string $filepath Chemin du fichier
 * @param int $maxWidth Largeur maximale
 * @param int $maxHeight Hauteur maximale
 * @return bool
 */
function resizeImage($filepath, $maxWidth = 800, $maxHeight = 600) {
    if (!file_exists($filepath)) {
        return false;
    }
    
    $imageInfo = getimagesize($filepath);
    if (!$imageInfo) {
        return false;
    }
    
    list($width, $height, $type) = $imageInfo;
    
    // Si l'image est déjà plus petite, ne rien faire
    if ($width <= $maxWidth && $height <= $maxHeight) {
        return true;
    }
    
    // Calculer les nouvelles dimensions en gardant le ratio
    $ratio = min($maxWidth / $width, $maxHeight / $height);
    $newWidth = round($width * $ratio);
    $newHeight = round($height * $ratio);
    
    // Créer l'image source selon le type
    switch ($type) {
        case IMAGETYPE_JPEG:
            $source = imagecreatefromjpeg($filepath);
            break;
        case IMAGETYPE_PNG:
            $source = imagecreatefrompng($filepath);
            break;
        case IMAGETYPE_GIF:
            $source = imagecreatefromgif($filepath);
            break;
        default:
            return false;
    }
    
    if (!$source) {
        return false;
    }
    
    // Créer la nouvelle image
    $destination = imagecreatetruecolor($newWidth, $newHeight);
    
    // Préserver la transparence pour PNG
    if ($type === IMAGETYPE_PNG) {
        imagealphablending($destination, false);
        imagesavealpha($destination, true);
    }
    
    // Redimensionner
    imagecopyresampled($destination, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
    
    // Sauvegarder selon le type
    switch ($type) {
        case IMAGETYPE_JPEG:
            $result = imagejpeg($destination, $filepath, 85);
            break;
        case IMAGETYPE_PNG:
            $result = imagepng($destination, $filepath, 8);
            break;
        case IMAGETYPE_GIF:
            $result = imagegif($destination, $filepath);
            break;
        default:
            $result = false;
    }
    
    // Libérer la mémoire
    imagedestroy($source);
    imagedestroy($destination);
    
    return $result;
}

/**
 * Nettoie les vieux fichiers temporaires (à appeler via cron)
 * @param int $days Nombre de jours avant suppression
 * @return int Nombre de fichiers supprimés
 */
function cleanOldFiles($days = 30) {
    $count = 0;
    $cutoff = time() - ($days * 24 * 60 * 60);
    
    $directories = [CV_PATH, COVER_LETTER_PATH, LOGO_PATH];
    
    foreach ($directories as $dir) {
        if (!is_dir($dir)) continue;
        
        $files = glob($dir . '/*');
        foreach ($files as $file) {
            if (is_file($file) && filemtime($file) < $cutoff) {
                if (unlink($file)) {
                    $count++;
                }
            }
        }
    }
    
    return $count;
}

/**
 * Vérifie si un fichier appartient à un utilisateur
 * @param string $filename Nom du fichier
 * @param int $userId ID de l'utilisateur
 * @return bool
 */
function isFileOwnedByUser($filename, $userId) {
    // Vérifie si le nom du fichier contient l'ID de l'utilisateur
    return strpos($filename, '_' . $userId . '_') !== false;
}