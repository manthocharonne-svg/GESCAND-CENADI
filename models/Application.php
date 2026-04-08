<?php
/**
 * Modèle Application
 * Gère toutes les opérations liées aux candidatures
 */

class Application {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    /**
     * Récupère une candidature par son ID
     * @param int $id
     * @return array|false
     */
    public function findById($id) {
        try {
            $stmt = $this->db->prepare("
                SELECT a.*, o.title as offer_title, o.location, o.duration_months,
                       u.first_name, u.last_name, u.email, u.phone,
                       sp.university, sp.field_of_study, sp.academic_level, sp.bio, sp.skills,
                       r.company_name
                FROM applications a
                JOIN offers o ON a.offer_id = o.id
                JOIN users u ON a.student_id = u.id
                LEFT JOIN student_profiles sp ON u.id = sp.user_id
                JOIN users ru ON o.recruiter_id = ru.id
                JOIN recruiter_profiles r ON ru.id = r.user_id
                WHERE a.id = :id
            ");
            $stmt->execute(['id' => $id]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Erreur Application::findById: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Crée une nouvelle candidature
     * @param array $data
     * @return int|false
     */
    public function create($data) {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO applications (offer_id, student_id, status, cover_letter, cv_path)
                VALUES (:offer_id, :student_id, :status, :cover_letter, :cv_path)
            ");
            
            $stmt->execute([
                'offer_id' => $data['offer_id'],
                'student_id' => $data['student_id'],
                'status' => $data['status'] ?? 'received',
                'cover_letter' => $data['cover_letter'],
                'cv_path' => $data['cv_path']
            ]);
            
            return $this->db->lastInsertId();
        } catch (PDOException $e) {
            error_log("Erreur Application::create: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Met à jour une candidature
     * @param int $id
     * @param array $data
     * @return bool
     */
    public function update($id, $data) {
        try {
            $fields = [];
            $params = ['id' => $id];
            
            if (isset($data['status'])) {
                $fields[] = "status = :status";
                $params['status'] = $data['status'];
            }
            
            if (isset($data['recruiter_notes'])) {
                $fields[] = "recruiter_notes = :recruiter_notes";
                $params['recruiter_notes'] = $data['recruiter_notes'];
            }
            
            if (empty($fields)) {
                return false;
            }
            
            $sql = "UPDATE applications SET " . implode(', ', $fields) . " WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            
            return $stmt->execute($params);
        } catch (PDOException $e) {
            error_log("Erreur Application::update: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Supprime une candidature
     * @param int $id
     * @return bool
     */
    public function delete($id) {
        try {
            $stmt = $this->db->prepare("DELETE FROM applications WHERE id = :id");
            return $stmt->execute(['id' => $id]);
        } catch (PDOException $e) {
            error_log("Erreur Application::delete: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Récupère toutes les candidatures avec filtres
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
                $where[] = "a.status = :status";
                $params['status'] = $filters['status'];
            }
            
            if (isset($filters['student_id'])) {
                $where[] = "a.student_id = :student_id";
                $params['student_id'] = $filters['student_id'];
            }
            
            if (isset($filters['offer_id'])) {
                $where[] = "a.offer_id = :offer_id";
                $params['offer_id'] = $filters['offer_id'];
            }
            
            if (isset($filters['recruiter_id'])) {
                $where[] = "o.recruiter_id = :recruiter_id";
                $params['recruiter_id'] = $filters['recruiter_id'];
            }
            
            $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
            
            $stmt = $this->db->prepare("
                SELECT a.*, o.title as offer_title, o.location,
                       u.first_name, u.last_name, u.email,
                       sp.university, sp.field_of_study, sp.academic_level,
                       r.company_name
                FROM applications a
                JOIN offers o ON a.offer_id = o.id
                JOIN users u ON a.student_id = u.id
                LEFT JOIN student_profiles sp ON u.id = sp.user_id
                JOIN users ru ON o.recruiter_id = ru.id
                JOIN recruiter_profiles r ON ru.id = r.user_id
                $whereClause
                ORDER BY a.applied_at DESC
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
            error_log("Erreur Application::getAll: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Compte le nombre de candidatures avec filtres
     * @param array $filters
     * @return int
     */
    public function count($filters = []) {
        try {
            $where = [];
            $params = [];
            
            if (isset($filters['status'])) {
                $where[] = "a.status = :status";
                $params['status'] = $filters['status'];
            }
            
            if (isset($filters['student_id'])) {
                $where[] = "a.student_id = :student_id";
                $params['student_id'] = $filters['student_id'];
            }
            
            if (isset($filters['offer_id'])) {
                $where[] = "a.offer_id = :offer_id";
                $params['offer_id'] = $filters['offer_id'];
            }
            
            if (isset($filters['recruiter_id'])) {
                $where[] = "o.recruiter_id = :recruiter_id";
                $params['recruiter_id'] = $filters['recruiter_id'];
            }
            
            $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
            
            $stmt = $this->db->prepare("
                SELECT COUNT(*) as total 
                FROM applications a
                JOIN offers o ON a.offer_id = o.id
                $whereClause
            ");
            
            $stmt->execute($params);
            return $stmt->fetch()['total'];
        } catch (PDOException $e) {
            error_log("Erreur Application::count: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Vérifie si un étudiant a déjà postulé à une offre
     * @param int $studentId
     * @param int $offerId
     * @return bool
     */
    public function hasApplied($studentId, $offerId) {
        try {
            $stmt = $this->db->prepare("
                SELECT id FROM applications 
                WHERE student_id = :student_id AND offer_id = :offer_id
            ");
            $stmt->execute(['student_id' => $studentId, 'offer_id' => $offerId]);
            return $stmt->fetch() !== false;
        } catch (PDOException $e) {
            error_log("Erreur Application::hasApplied: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Change le statut d'une candidature
     * @param int $id
     * @param string $status
     * @param string|null $notes
     * @return bool
     */
    public function updateStatus($id, $status, $notes = null) {
        try {
            $stmt = $this->db->prepare("
                UPDATE applications 
                SET status = :status, recruiter_notes = :notes 
                WHERE id = :id
            ");
            return $stmt->execute([
                'status' => $status,
                'notes' => $notes,
                'id' => $id
            ]);
        } catch (PDOException $e) {
            error_log("Erreur Application::updateStatus: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Récupère les statistiques d'un étudiant
     * @param int $studentId
     * @return array
     */
    public function getStudentStats($studentId) {
        try {
            $stats = [];
            
            $stmt = $this->db->prepare("
                SELECT status, COUNT(*) as count 
                FROM applications 
                WHERE student_id = :student_id 
                GROUP BY status
            ");
            $stmt->execute(['student_id' => $studentId]);
            
            while ($row = $stmt->fetch()) {
                $stats[$row['status']] = $row['count'];
            }
            
            return $stats;
        } catch (PDOException $e) {
            error_log("Erreur Application::getStudentStats: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Récupère les statistiques d'un recruteur
     * @param int $recruiterId
     * @return array
     */
    public function getRecruiterStats($recruiterId) {
        try {
            $stats = [];
            
            $stmt = $this->db->prepare("
                SELECT a.status, COUNT(*) as count 
                FROM applications a
                JOIN offers o ON a.offer_id = o.id
                WHERE o.recruiter_id = :recruiter_id 
                GROUP BY a.status
            ");
            $stmt->execute(['recruiter_id' => $recruiterId]);
            
            while ($row = $stmt->fetch()) {
                $stats[$row['status']] = $row['count'];
            }
            
            return $stats;
        } catch (PDOException $e) {
            error_log("Erreur Application::getRecruiterStats: " . $e->getMessage());
            return [];
        }
    }
}