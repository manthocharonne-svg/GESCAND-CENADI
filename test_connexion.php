<?php
/**
 * PAGE DE DIAGNOSTIC — Supprimer après la soutenance
 * Accès : http://localhost/gestion_cenadi/test_connexion.php
 */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/constants.php';

echo "<style>body{font-family:monospace;background:#0d1a12;color:#e4ede7;padding:2rem;}
.ok{color:#22c55e;} .err{color:#ef4444;} .warn{color:#f59e0b;}
table{border-collapse:collapse;width:100%;} td,th{padding:8px 12px;border:1px solid #243829;text-align:left;}
th{background:#1a2e20;} h2{color:#22c55e;margin-top:2rem;}
</style>";

echo "<h1>🔍 Diagnostic CENADI</h1>";

// Test connexion BDD
echo "<h2>1. Connexion base de données</h2>";
try {
    $db = getDB();
    echo "<p class='ok'>✅ Connexion OK — Base: <b>" . DB_NAME . "</b></p>";
} catch (Exception $e) {
    echo "<p class='err'>❌ ERREUR : " . $e->getMessage() . "</p>";
    echo "<p class='warn'>⚠️ Vérifiez config/database.php (DB_HOST, DB_NAME, DB_USER, DB_PASS)</p>";
    exit;
}

// Test tables
echo "<h2>2. Tables existantes</h2>";
$tables = ['users','student_profiles','recruiter_profiles','offers','applications','notifications'];
foreach ($tables as $t) {
    try {
        $c = $db->query("SELECT COUNT(*) FROM $t")->fetchColumn();
        echo "<p class='ok'>✅ Table <b>$t</b> — $c enregistrement(s)</p>";
    } catch (Exception $e) {
        echo "<p class='err'>❌ Table <b>$t</b> MANQUANTE — Importez database.sql !</p>";
    }
}

// Test utilisateurs
echo "<h2>3. Comptes utilisateurs</h2>";
try {
    $users = $db->query("SELECT id, email, password, role, is_active FROM users ORDER BY id")->fetchAll();
    if (empty($users)) {
        echo "<p class='err'>❌ Aucun utilisateur — Importez database.sql !</p>";
    } else {
        echo "<table><tr><th>ID</th><th>Email</th><th>Mot de passe (BDD)</th><th>Rôle</th><th>Actif</th><th>Test login</th></tr>";
        foreach ($users as $u) {
            $testPwd = 'password123';
            $loginOk = ($u['password'] === $testPwd);
            echo "<tr>
                <td>{$u['id']}</td>
                <td><b>{$u['email']}</b></td>
                <td>{$u['password']}</td>
                <td>{$u['role']}</td>
                <td>" . ($u['is_active'] ? "<span class='ok'>OUI</span>" : "<span class='err'>NON</span>") . "</td>
                <td>" . ($loginOk ? "<span class='ok'>✅ password123 OK</span>" : "<span class='err'>❌ password123 échoue</span>") . "</td>
            </tr>";
        }
        echo "</table>";
    }
} catch (Exception $e) {
    echo "<p class='err'>❌ " . $e->getMessage() . "</p>";
}

// Test authentification directe
echo "<h2>4. Test authentification directe</h2>";
$testAccounts = [
    ['admin@cenadi.cm',     'password123'],
    ['jean@univ.cm',        'password123'],
    ['recruteur@cenadi.cm', 'password123'],
];
foreach ($testAccounts as $acc) {
    $stmt = $db->prepare("SELECT id, password, is_active FROM users WHERE email = ?");
    $stmt->execute([$acc[0]]);
    $user = $stmt->fetch();
    if (!$user) {
        echo "<p class='err'>❌ <b>{$acc[0]}</b> — Email introuvable en base</p>";
    } elseif (!$user['is_active']) {
        echo "<p class='warn'>⚠️ <b>{$acc[0]}</b> — Compte désactivé (is_active=0)</p>";
    } elseif ($user['password'] !== $acc[1]) {
        echo "<p class='err'>❌ <b>{$acc[0]}</b> — Mot de passe BDD='{$user['password']}' ≠ '{$acc[1]}'</p>";
    } else {
        echo "<p class='ok'>✅ <b>{$acc[0]}</b> / {$acc[1]} — Connexion devrait fonctionner</p>";
    }
}

echo "<h2>5. BASE_URL détectée</h2>";
echo "<p>BASE_URL = <b>" . BASE_URL . "</b></p>";
echo "<p>Page login = <b>" . BASE_URL . "/views/auth/login.php</b></p>";

echo "<br><hr><p style='color:#4d7558;font-size:.8rem;'>Supprimez ce fichier après la soutenance : <b>test_connexion.php</b></p>";
