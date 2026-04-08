<?php
require_once __DIR__ . '/../../config/constants.php';
http_response_code(404);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - Page non trouvée</title>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/custom.css">
</head>
<body class="bg-app flex items-center justify-center min-h-screen">
    <div class="card text-center max-w-md w-full p-12">
        <div class="text-6xl font-bold text-primary mb-4">404</div>
        <h1 class="text-2xl font-bold text-white mb-4">Page non trouvée</h1>
        <p class="text-muted mb-8">Désolé, la page que vous recherchez n'existe pas ou a été déplacée.</p>
        
        <div class="flex flex-col gap-4">
            <a href="<?= BASE_URL ?>" class="btn btn-primary">Retour à l'accueil</a>
            <button onclick="window.history.back()" class="btn btn-secondary">Page précédente</button>
        </div>
        
        <div class="mt-8 text-xs text-muted">
            <p>Si vous pensez qu'il s'agit d'une erreur, veuillez contacter le support.</p>
        </div>
    </div>
</body>
</html>
