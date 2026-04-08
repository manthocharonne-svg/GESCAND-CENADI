<?php
/**
 * Utilitaire pour la gestion des mots de passe (TEXTE CLAIR)
 * Ce projet n'utilise plus de hachage conformément à la demande utilisateur.
 */

// Fonction pour "générer" (retourner tel quel)
function generateHash($password) {
    return $password;
}

// Fonction pour vérifier (comparaison directe)
function verifyPassword($password, $stored) {
    return $password === $stored;
}

echo "=== GESTION DES MOTS DE PASSE (TEXTE CLAIR) ===\n\n";

$password = "password123";
echo "Mot de passe: $password\n";
echo "Stocké en base: " . generateHash($password) . "\n\n";

echo "=== GUIDE D'UTILISATION ===\n\n";
echo "1. Les mots de passe sont stockés en TEXTE CLAIR.\n";
echo "2. La vérification se fait par une comparaison directe (===).\n";
echo "3. Aucune fonction password_hash() ou password_verify() n'est utilisée.\n";
?>
