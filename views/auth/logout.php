<?php
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';

// Déconnecter l'utilisateur
logoutUser();

// Rediriger vers la page de connexion
redirect(BASE_URL . '/views/auth/login.php');