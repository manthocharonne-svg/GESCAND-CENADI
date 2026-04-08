<?php
/**
 * Modèle User
 * Gère toutes les opérations liées aux utilisateurs
 */

class User {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    /**
     * Récupère un utilisateur par son ID
     * @param int $id
     * @return array|false
     */
    public function findById($id) {
        try {
            $stmt = $this->db->prepare("
                SELECT u.*, 
                       CASE 
                           WHEN u.role = 'student' THEN sp.university
                           WHEN u.role = 'recruiter' THEN rp.company_name
                           ELSE NULL
                       END as extra_info
                FROM users u
                LEFT JOIN student_profiles sp ON u.id = sp.user_id AND u.role = 'student'
                LEFT JOIN recruiter_profiles rp ON u.id = rp.user_id AND u.role = 'recruiter'
                WHERE u.id = :id
            ");
            $stmt->execute(['id' => $id]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Erreur User::findById: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Récupère un utilisateur par email
     * @param string $email
     * @return array|false
     */
    public function findByEmail($email) {
        try {
            $stmt = $this->db->prepare("SELECT * FROM users WHERE email = :email");
            $stmt->execute(['email' => $email]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Erreur User::findByEmail: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Crée un nouvel utilisateur
     * @param array $data
     * @return int|false ID de l'utilisateur créé ou false
     */
    public function create($data) {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO users (email, password, role, first_name, last_name, phone, is_active)
                VALUES (:email, :password, :role, :first_name, :last_name, :phone, :is_active)
            ");
            
            $stmt->execute([
                'email' => $data['email'],
                'password' => $data['password'] ?? null,
                'role' => $data['role'],
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'phone' => $data['phone'] ?? null,
                'is_active' => $data['is_active'] ?? 1
            ]);
            
            return $this->db->lastInsertId();
        } catch (PDOException $e) {
            error_log("Erreur User::create: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Met à jour un utilisateur
     * @param int $id
     * @param array $data
     * @return bool
     */
    public function update($id, $data) {
        try {
            $fields = [];
            $params = ['id' => $id];
            
            foreach ($data as $key => $value) {
                if (in_array($key, ['first_name', 'last_name', 'phone', 'is_active'])) {
                    $fields[] = "$key = :$key";
                    $params[$key] = $value;
                }
            }
            
            if (empty($fields)) {
                return false;
            }
            
            $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            
            return $stmt->execute($params);
        } catch (PDOException $e) {
            error_log("Erreur User::update: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Supprime un utilisateur
     * @param int $id
     * @return bool
     */
    public function delete($id) {
        try {
            $stmt = $this->db->prepare("DELETE FROM users WHERE id = :id");
            return $stmt->execute(['id' => $id]);
        } catch (PDOException $e) {
            error_log("Erreur User::delete: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Récupère tous les utilisateurs avec filtres
     * @param array $filters
     * @param int $limit
     * @param int $offset
     * @return array
     */
    public function getAll($filters = [], $limit = 10, $offset = 0) {
        try {
            $where = [];
            $params = [];
            
            if (isset($filters['role'])) {
                $where[] = "u.role = :role";
                $params['role'] = $filters['role'];
            }
            
            if (isset($filters['is_active'])) {
                $where[] = "u.is_active = :is_active";
                $params['is_active'] = $filters['is_active'];
            }
            
            if (isset($filters['search'])) {
                $where[] = "(u.first_name LIKE :search OR u.last_name LIKE :search OR u.email LIKE :search)";
                $params['search'] = "%{$filters['search']}%";
            }
            
            $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
            
            $stmt = $this->db->prepare("
                SELECT u.*,
                       CASE 
                           WHEN u.role = 'student' THEN sp.university
                           WHEN u.role = 'recruiter' THEN rp.company_name
                           ELSE NULL
                       END as extra_info
                FROM users u
                LEFT JOIN student_profiles sp ON u.id = sp.user_id AND u.role = 'student'
                LEFT JOIN recruiter_profiles rp ON u.id = rp.user_id AND u.role = 'recruiter'
                $whereClause
                ORDER BY u.created_at DESC
                LIMIT :limit OFFSET :offset
            ");
            
            foreach ($params as $key => $value) {
                $stmt->bindValue(":$key", $value);
            }
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Erreur User::getAll: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Compte le nombre d'utilisateurs avec filtres
     * @param array $filters
     * @return int
     */
    public function count($filters = []) {
        try {
            $where = [];
            $params = [];
            
            if (isset($filters['role'])) {
                $where[] = "role = :role";
                $params['role'] = $filters['role'];
            }
            
            if (isset($filters['is_active'])) {
                $where[] = "is_active = :is_active";
                $params['is_active'] = $filters['is_active'];
            }
            
            if (isset($filters['search'])) {
                $where[] = "(first_name LIKE :search OR last_name LIKE :search OR email LIKE :search)";
                $params['search'] = "%{$filters['search']}%";
            }
            
            $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
            
            $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM users $whereClause");
            $stmt->execute($params);
            
            return $stmt->fetch()['total'];
        } catch (PDOException $e) {
            error_log("Erreur User::count: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Active/désactive un utilisateur
     * @param int $id
     * @return bool
     */
    public function toggleActive($id) {
        try {
            $stmt = $this->db->prepare("UPDATE users SET is_active = NOT is_active WHERE id = :id");
            return $stmt->execute(['id' => $id]);
        } catch (PDOException $e) {
            error_log("Erreur User::toggleActive: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Vérifie si un email existe déjà
     * @param string $email
     * @param int|null $excludeId
     * @return bool
     */
    public function emailExists($email, $excludeId = null) {
        try {
            if ($excludeId) {
                $stmt = $this->db->prepare("SELECT id FROM users WHERE email = :email AND id != :id");
                $stmt->execute(['email' => $email, 'id' => $excludeId]);
            } else {
                $stmt = $this->db->prepare("SELECT id FROM users WHERE email = :email");
                $stmt->execute(['email' => $email]);
            }
            
            return $stmt->fetch() !== false;
        } catch (PDOException $e) {
            error_log("Erreur User::emailExists: " . $e->getMessage());
            return false;
        }
    }
}