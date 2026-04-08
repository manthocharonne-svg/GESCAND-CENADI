<?php
/**
 * header.php - En-tête global CENADI
 * Charge automatiquement toutes les dépendances nécessaires
 */

// Chargement sécurisé des dépendances (guard pour éviter double inclusion)
if (!function_exists('escape')) {
    require_once __DIR__ . '/../../includes/functions.php';
}
if (!function_exists('icon')) {
    require_once __DIR__ . '/../../includes/icons.php';
}
if (!function_exists('getFlashMessage')) {
    require_once __DIR__ . '/../../includes/session.php';
}
?>
<!DOCTYPE html>
<html lang="fr" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? escape($pageTitle) : 'CENADI' ?> — Gestion des Stages</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/custom.css">
    <!-- Anti-flash thème : appliqué immédiatement AVANT le rendu -->
    <script>
    (function(){
        try {
            var t = localStorage.getItem('theme');
            if (t === 'light' || t === 'dark') {
                document.documentElement.setAttribute('data-theme', t);
            }
        } catch(e) {}
    })();
    </script>
</head>
<body class="role-<?= getCurrentUserRole() ?? 'guest' ?>">

<?php
// Message flash
$flash = getFlashMessage();
if ($flash):
    $flashType = ($flash['type'] === MSG_SUCCESS) ? 'success' : 'danger';
?>
    <div id="flash-message" style="position:fixed;top:1.25rem;right:1.25rem;z-index:9999;min-width:300px;max-width:420px;">
        <div class="alert alert-<?= $flashType ?>" style="margin:0;display:flex;align-items:center;justify-content:space-between;gap:10px;animation:slideIn .3s ease-out;">
            <div style="display:flex;align-items:center;gap:10px;">
                <span style="font-size:1rem;"><?= $flashType === 'success' ? '✅' : '❌' ?></span>
                <p style="margin:0;font-weight:500;font-size:.875rem;"><?= escape($flash['message']) ?></p>
            </div>
            <button onclick="var m=document.getElementById('flash-message');if(m)m.remove();"
                    style="background:none;border:none;cursor:pointer;color:currentColor;opacity:.5;font-size:1.1rem;line-height:1;padding:2px;flex-shrink:0;">&#x2715;</button>
        </div>
    </div>
    <style>@keyframes slideIn{from{transform:translateX(110%);opacity:0}to{transform:translateX(0);opacity:1}}</style>
    <script>
    setTimeout(function(){
        var m = document.getElementById('flash-message');
        if (m) {
            m.style.transition = 'opacity .4s, transform .4s';
            m.style.opacity = '0';
            m.style.transform = 'translateX(20px)';
            setTimeout(function(){ if(m.parentNode) m.parentNode.removeChild(m); }, 400);
        }
    }, 5000);
    </script>
<?php endif; ?>

<div class="app-layout">
