<?php
/**
 * Fonctions d'authentification — CENADI
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/session.php';

/**
 * Authentifie un utilisateur
 * Email comparé en lowercase, password comparé brut
 */
function authenticateUser($email, $password) {
    try {
        $db = getDB();

        // Normaliser l'email (lowercase + trim)
        $email = strtolower(trim($email));
        $password = trim($password);

        $stmt = $db->prepare(
            "SELECT id, email, password, role, first_name, last_name, is_active
             FROM users
             WHERE LOWER(TRIM(email)) = :email"
        );
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if (!$user) {
            return false; // Email introuvable
        }

        if (!$user['is_active']) {
            return false; // Compte désactivé
        }

        // Comparaison mot de passe en clair
        if (trim($user['password']) !== $password) {
            return false;
        }

        unset($user['password']);
        return $user;

    } catch (PDOException $e) {
        error_log("Erreur auth: " . $e->getMessage());
        return false;
    }
}

/**
 * Enregistre un nouvel utilisateur (étudiants uniquement via formulaire public)
 */
function registerUser($data) {
    try {
        $db = getDB();

        $email = strtolower(trim($data['email']));

        $stmt = $db->prepare("SELECT id FROM users WHERE LOWER(TRIM(email)) = :email");
        $stmt->execute(['email' => $email]);
        if ($stmt->fetch()) return false;

        $stmt = $db->prepare(
            "INSERT INTO users (email, password, role, first_name, last_name, phone)
             VALUES (:email, :password, :role, :first_name, :last_name, :phone)"
        );
        $stmt->execute([
            'email'      => $email,
            'password'   => trim($data['password']),
            'role'       => $data['role'],
            'first_name' => $data['first_name'],
            'last_name'  => $data['last_name'],
            'phone'      => $data['phone'] ?? null,
        ]);

        $userId = (int)$db->lastInsertId();

        if ($data['role'] === ROLE_STUDENT) {
            createStudentProfile($userId, $data);
        } elseif ($data['role'] === ROLE_RECRUITER) {
            createRecruiterProfile($userId, $data);
        }

        return $userId;

    } catch (PDOException $e) {
        error_log("Erreur registerUser: " . $e->getMessage());
        return false;
    }
}

function createStudentProfile($userId, $data) {
    try {
        $db = getDB();
        $stmt = $db->prepare(
            "INSERT INTO student_profiles (user_id, university, field_of_study, academic_level)
             VALUES (:user_id, :university, :field_of_study, :academic_level)"
        );
        $stmt->execute([
            'user_id'        => $userId,
            'university'     => $data['university']     ?? '',
            'field_of_study' => $data['field_of_study'] ?? '',
            'academic_level' => $data['academic_level'] ?? 'licence1',
        ]);
        return true;
    } catch (PDOException $e) {
        error_log("Erreur createStudentProfile: " . $e->getMessage());
        return false;
    }
}

function createRecruiterProfile($userId, $data) {
    try {
        $db = getDB();
        $stmt = $db->prepare(
            "INSERT INTO recruiter_profiles (user_id, company_name, company_address, company_description)
             VALUES (:user_id, :company_name, :company_address, :company_description)"
        );
        $stmt->execute([
            'user_id'             => $userId,
            'company_name'        => $data['company_name']        ?? 'CENADI',
            'company_address'     => $data['company_address']     ?? '',
            'company_description' => $data['company_description'] ?? '',
        ]);
        return true;
    } catch (PDOException $e) {
        error_log("Erreur createRecruiterProfile: " . $e->getMessage());
        return false;
    }
}

function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function validatePassword($password) {
    return strlen(trim($password)) >= 8;
}

function sanitizeInput($data) {
    return htmlspecialchars(stripslashes(trim($data)), ENT_QUOTES, 'UTF-8');
}

function emailExists($email) {
    try {
        $db = getDB();
        $stmt = $db->prepare("SELECT id FROM users WHERE LOWER(TRIM(email)) = :email");
        $stmt->execute(['email' => strtolower(trim($email))]);
        return $stmt->fetch() !== false;
    } catch (PDOException $e) {
        return false;
    }
}
