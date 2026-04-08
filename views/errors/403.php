<?php
require_once __DIR__ . '/../../config/constants.php';
http_response_code(403);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 - Accès interdit</title>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/custom.css">
</head>
<body class="bg-app flex items-center justify-center min-h-screen">
    <div class="card text-center max-w-md w-full p-12">
        <div class="text-6xl font-bold text-primary mb-4">403</div>
        <h1 class="text-2xl font-bold text-white mb-4">Accès interdit</h1>
        <p class="text-muted mb-8">Vous n'avez pas les autorisations nécessaires pour accéder à cette ressource.</p>
        
        <div class="flex flex-col gap-4">
            <a href="<?= BASE_URL ?>" class="btn btn-primary">Retour à l'accueil</a>
            <button onclick="window.history.back()" class="btn btn-secondary">Page précédente</button>
        </div>
        
        <div class="mt-8 p-4 bg-app border border-gray-800 rounded-lg">
            <p class="text-xs text-muted">
                💡 Assurez-vous d'être connecté avec le bon rôle pour accéder à cette section.
            </p>
        </div>
    </div>
</body>
</html>
