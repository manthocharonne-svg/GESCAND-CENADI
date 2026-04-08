<?php
/**
 * Modèle Offer
 * Gère toutes les opérations liées aux offres de stage
 */

class Offer {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    /**
     * Récupère une offre par son ID
     * @param int $id
     * @return array|false
     */
    public function findById($id) {
        try {
            $stmt = $this->db->prepare("
                SELECT o.*, r.company_name, r.company_description, r.company_address, r.website,
                       u.email as recruiter_email, u.phone as recruiter_phone,
                       u.first_name as recruiter_first_name, u.last_name as recruiter_last_name
                FROM offers o
                JOIN users u ON o.recruiter_id = u.id
                JOIN recruiter_profiles r ON u.id = r.user_id
                WHERE o.id = :id
            ");
            $stmt->execute(['id' => $id]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Erreur Offer::findById: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Crée une nouvelle offre
     * @param array $data
     * @return int|false
     */
    public function create($data) {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO offers (recruiter_id, title, description, requirements, location, 
                                   duration_months, start_date, deadline, salary, status)
                VALUES (:recruiter_id, :title, :description, :requirements, :location,
                        :duration_months, :start_date, :deadline, :salary, :status)
            ");
            
            $stmt->execute([
                'recruiter_id' => $data['recruiter_id'],
                'title' => $data['title'],
                'description' => $data['description'],
                'requirements' => $data['requirements'] ?? null,
                'location' => $data['location'],
                'duration_months' => $data['duration_months'],
                'start_date' => $data['start_date'] ?? null,
                'deadline' => $data['deadline'],
                'salary' => $data['salary'] ?? null,
                'status' => $data['status'] ?? 'active'
            ]);
            
            return $this->db->lastInsertId();
        } catch (PDOException $e) {
            error_log("Erreur Offer::create: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Met à jour une offre
     * @param int $id
     * @param array $data
     * @return bool
     */
    public function update($id, $data) {
        try {
            $stmt = $this->db->prepare("
                UPDATE offers 
                SET title = :title,
                    description = :description,
                    requirements = :requirements,
                    location = :location,
                    duration_months = :duration_months,
                    start_date = :start_date,
                    deadline = :deadline,
                    salary = :salary,
                    status = :status
                WHERE id = :id
            ");
            
            return $stmt->execute([
                'title' => $data['title'],
                'description' => $data['description'],
                'requirements' => $data['requirements'] ?? null,
                'location' => $data['location'],
                'duration_months' => $data['duration_months'],
                'start_date' => $data['start_date'] ?? null,
                'deadline' => $data['deadline'],
                'salary' => $data['salary'] ?? null,
                'status' => $data['status'],
                'id' => $id
            ]);
        } catch (PDOException $e) {
            error_log("Erreur Offer::update: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Supprime une offre
     * @param int $id
     * @return bool
     */
    public function delete($id) {
        try {
            $stmt = $this->db->prepare("DELETE FROM offers WHERE id = :id");
            return $stmt->execute(['id' => $id]);
        } catch (PDOException $e) {
            error_log("Erreur Offer::delete: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Récupère toutes les offres avec filtres
     * @param array $filters
     * @param int $limit
     * @param int $offset
     * @return array
     */
    public function getAll($filters = [], $limit = 10, $offset = 0) {
        try {
            $where = [];
            $params = [];
            
            if (isset($filters['status'])) {
                $where[] = "o.status = :status";
                $params['status'] = $filters['status'];
            }
            
            if (isset($filters['recruiter_id'])) {
                $where[] = "o.recruiter_id = :recruiter_id";
                $params['recruiter_id'] = $filters['recruiter_id'];
            }
            
            if (isset($filters['search'])) {
                $where[] = "(o.title LIKE :search OR o.description LIKE :search OR r.company_name LIKE :search)";
                $params['search'] = "%{$filters['search']}%";
            }
            
            if (isset($filters['location'])) {
                $where[] = "o.location LIKE :location";
                $params['location'] = "%{$filters['location']}%";
            }
            
            if (isset($filters['active_only']) && $filters['active_only']) {
                $where[] = "o.status = 'active' AND o.deadline >= CURDATE()";
            }
            
            $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
            
            $stmt = $this->db->prepare("
                SELECT o.*, r.company_name,
                       (SELECT COUNT(*) FROM applications WHERE offer_id = o.id) as application_count
                FROM offers o
                JOIN users u ON o.recruiter_id = u.id
                JOIN recruiter_profiles r ON u.id = r.user_id
                $whereClause
                ORDER BY o.created_at DESC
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
            error_log("Erreur Offer::getAll: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Compte le nombre d'offres avec filtres
     * @param array $filters
     * @return int
     */
    public function count($filters = []) {
        try {
            $where = [];
            $params = [];
            
            if (isset($filters['status'])) {
                $where[] = "o.status = :status";
                $params['status'] = $filters['status'];
            }
            
            if (isset($filters['recruiter_id'])) {
                $where[] = "o.recruiter_id = :recruiter_id";
                $params['recruiter_id'] = $filters['recruiter_id'];
            }
            
            if (isset($filters['search'])) {
                $where[] = "(o.title LIKE :search OR o.description LIKE :search OR r.company_name LIKE :search)";
                $params['search'] = "%{$filters['search']}%";
            }
            
            if (isset($filters['location'])) {
                $where[] = "o.location LIKE :location";
                $params['location'] = "%{$filters['location']}%";
            }
            
            if (isset($filters['active_only']) && $filters['active_only']) {
                $where[] = "o.status = 'active' AND o.deadline >= CURDATE()";
            }
            
            $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
            
            $stmt = $this->db->prepare("
                SELECT COUNT(*) as total 
                FROM offers o
                JOIN users u ON o.recruiter_id = u.id
                JOIN recruiter_profiles r ON u.id = r.user_id
                $whereClause
            ");
            
            $stmt->execute($params);
            return $stmt->fetch()['total'];
        } catch (PDOException $e) {
            error_log("Erreur Offer::count: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Change le statut d'une offre
     * @param int $id
     * @param string $status
     * @return bool
     */
    public function updateStatus($id, $status) {
        try {
            $stmt = $this->db->prepare("UPDATE offers SET status = :status WHERE id = :id");
            return $stmt->execute(['status' => $status, 'id' => $id]);
        } catch (PDOException $e) {
            error_log("Erreur Offer::updateStatus: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Vérifie si une offre appartient à un recruteur
     * @param int $offerId
     * @param int $recruiterId
     * @return bool
     */
    public function belongsToRecruiter($offerId, $recruiterId) {
        try {
            $stmt = $this->db->prepare("SELECT id FROM offers WHERE id = :id AND recruiter_id = :recruiter_id");
            $stmt->execute(['id' => $offerId, 'recruiter_id' => $recruiterId]);
            return $stmt->fetch() !== false;
        } catch (PDOException $e) {
            error_log("Erreur Offer::belongsToRecruiter: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Récupère les offres expirées
     * @return array
     */
    public function getExpired() {
        try {
            $stmt = $this->db->query("
                SELECT o.*, r.company_name
                FROM offers o
                JOIN users u ON o.recruiter_id = u.id
                JOIN recruiter_profiles r ON u.id = r.user_id
                WHERE o.status = 'active' AND o.deadline < CURDATE()
                ORDER BY o.deadline DESC
            ");
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Erreur Offer::getExpired: " . $e->getMessage());
            return [];
        }
    }
}