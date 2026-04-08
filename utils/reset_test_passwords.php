<?php
/**
 * Script de réinitialisation des mots de passe de test (EN CLAIR)
 * Exécutez ce fichier pour réinitialiser tous les mots de passe à "password123"
 */

require_once __DIR__ . '/../config/database.php';

$password = "password123";

echo "==============================================\n";
echo "RÉINITIALISATION DES MOTS DE PASSE (EN CLAIR)\n";
echo "==============================================\n\n";

echo "Nouveau mot de passe: $password\n\n";

try {
    $db = getDB();
    
    // Liste des emails de test
    $testEmails = [
        'admin@university.cm',
        'student1@university.cm',
        'student2@university.cm',
        'recruiter1@company.cm',
        'recruiter2@company.cm'
    ];
    
    echo "Mise à jour des utilisateurs...\n\n";
    
    // Préparer la requête
    $stmt = $db->prepare("UPDATE users SET password = :password WHERE email = :email");
    
    $updated = 0;
    foreach ($testEmails as $email) {
        $stmt->execute([
            'password' => $password,
            'email' => $email
        ]);
        
        if ($stmt->rowCount() > 0) {
            echo "✓ $email - Mis à jour\n";
            $updated++;
        } else {
            echo "✗ $email - Non trouvé ou déjà à jour\n";
        }
    }
    
    echo "\n";
    echo "==============================================\n";
    echo "RÉSULTAT\n";
    echo "==============================================\n";
    echo "Utilisateurs mis à jour: $updated\n";
    echo "Mot de passe: password123\n\n";
    
    echo "✓ SUCCÈS! Tous les mots de passe sont maintenant stockés en clair!\n";
    
} catch (PDOException $e) {
    echo "ERREUR: " . $e->getMessage() . "\n";
}

echo "\n==============================================\n";
echo "COMPTES DE TEST DISPONIBLES\n";
echo "==============================================\n\n";

$accounts = [
    ['Type' => 'Étudiant', 'Email' => 'student1@university.cm', 'Mot de passe' => 'password123'],
    ['Type' => 'Étudiant', 'Email' => 'student2@university.cm', 'Mot de passe' => 'password123'],
    ['Type' => 'Recruteur', 'Email' => 'recruiter1@company.cm', 'Mot de passe' => 'password123'],
    ['Type' => 'Recruteur', 'Email' => 'recruiter2@company.cm', 'Mot de passe' => 'password123'],
    ['Type' => 'Admin', 'Email' => 'admin@university.cm', 'Mot de passe' => 'password123'],
];

foreach ($accounts as $account) {
    echo sprintf("%-15s | %-30s | %s\n", $account['Type'], $account['Email'], $account['Mot de passe']);
}

echo "\n";
?>
