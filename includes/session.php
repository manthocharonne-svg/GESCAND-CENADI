<?php
/**
 * Gestion sécurisée des sessions
 */

// Démarrer la session si elle n'est pas déjà démarrée
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', 0); // Mettre à 1 en production HTTPS
    session_start();
}

/**
 * Vérifie si l'utilisateur est connecté
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_role']);
}

/**
 * Vérifie si l'utilisateur a un rôle spécifique
 * @param string|array $roles
 * @return bool
 */
function hasRole($roles) {
    if (!isLoggedIn()) {
        return false;
    }
    
    $roles = is_array($roles) ? $roles : [$roles];
    return in_array($_SESSION['user_role'], $roles);
}

/**
 * Redirige si l'utilisateur n'est pas connecté
 * @param string $redirect
 */
function requireLogin($redirect = '/views/auth/login.php') {
    if (!isLoggedIn()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        header('Location: ' . BASE_URL . $redirect);
        exit;
    }
}

/**
 * Redirige si l'utilisateur n'a pas le bon rôle
 * @param string|array $roles
 * @param string $redirect
 */
function requireRole($roles, $redirect = '/index.php') {
    requireLogin();
    
    if (!hasRole($roles)) {
        $_SESSION['error'] = "Vous n'avez pas l'autorisation d'accéder à cette page.";
        header('Location: ' . BASE_URL . $redirect);
        exit;
    }
}

/**
 * Connecte un utilisateur
 * @param array $user
 */
function loginUser($user) {
    // Régénérer l'ID de session pour éviter la fixation de session
    session_regenerate_id(true);
    
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
    $_SESSION['last_activity'] = time();
}

/**
 * Déconnecte l'utilisateur
 */
function logoutUser() {
    $_SESSION = [];
    
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
    
    session_destroy();
}

/**
 * Vérifie le timeout de session
 */
function checkSessionTimeout() {
    if (isLoggedIn()) {
        if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > SESSION_LIFETIME)) {
            logoutUser();
            $_SESSION['error'] = "Votre session a expiré. Veuillez vous reconnecter.";
            header('Location: ' . BASE_URL . '/views/auth/login.php');
            exit;
        }
        $_SESSION['last_activity'] = time();
    }
}

/**
 * Récupère l'ID de l'utilisateur connecté
 * @return int|null
 */
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Récupère le rôle de l'utilisateur connecté
 * @return string|null
 */
function getCurrentUserRole() {
    return $_SESSION['user_role'] ?? null;
}

/**
 * Récupère le nom de l'utilisateur connecté
 * @return string|null
 */
function getCurrentUserName() {
    return $_SESSION['user_name'] ?? null;
}

/**
 * Définit un message flash
 * @param string $type (success, error, warning, info)
 * @param string $message
 */
function setFlashMessage($type, $message) {
    $_SESSION['flash_message'] = [
        'type' => $type,
        'message' => $message
    ];
}

/**
 * Récupère et supprime le message flash
 * @return array|null
 */
function getFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $message;
    }
    return null;
}

// Vérifier le timeout à chaque requête
checkSessionTimeout();