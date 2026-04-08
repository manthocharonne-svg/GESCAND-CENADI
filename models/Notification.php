<?php
/**
 * Notification.php — Modèle de gestion des notifications CENADI
 *
 * Déclenche automatiquement les notifications dans ces cas :
 *  - Étudiant postule        → notification au recruteur
 *  - Recruteur change statut → notification à l'étudiant
 *  - Nouvelle offre publiée  → notification à tous les étudiants actifs
 *  - Offre expirée           → notification au recruteur
 */

class Notification
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // =========================================================
    //  CRÉATION
    // =========================================================

    /**
     * Crée une notification pour un utilisateur précis.
     */
    public function create(
        int    $userId,
        string $title,
        string $message,
        string $relatedType = 'system',
        ?int   $relatedId   = null
    ): int {
        $stmt = $this->db->prepare("
            INSERT INTO notifications (user_id, title, message, related_type, related_id)
            VALUES (:user_id, :title, :message, :related_type, :related_id)
        ");
        $stmt->execute([
            'user_id'      => $userId,
            'title'        => $title,
            'message'      => $message,
            'related_type' => $relatedType,
            'related_id'   => $relatedId,
        ]);
        return (int) $this->db->lastInsertId();
    }

    // =========================================================
    //  NOTIFICATIONS MÉTIER
    // =========================================================

    /**
     * Notifie le recruteur quand un étudiant postule.
     * Appelé dans : views/student/apply.php
     */
    public function notifyNewApplication(int $applicationId): void
    {
        $stmt = $this->db->prepare("
            SELECT a.id, o.title as offer_title, o.recruiter_id,
                   u.first_name, u.last_name
            FROM applications a
            JOIN offers o ON a.offer_id = o.id
            JOIN users  u ON a.student_id = u.id
            WHERE a.id = :id
        ");
        $stmt->execute(['id' => $applicationId]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$data) return;

        $this->create(
            $data['recruiter_id'],
            'Nouvelle candidature reçue',
            "{$data['first_name']} {$data['last_name']} a postulé pour « {$data['offer_title']} »",
            'application',
            $applicationId
        );
    }

    /**
     * Notifie l'étudiant quand son statut de candidature change.
     * Appelé dans : views/recruiter/application_detail.php
     */
    public function notifyStatusChange(int $applicationId, string $newStatus): void
    {
        $stmt = $this->db->prepare("
            SELECT a.student_id, o.title as offer_title
            FROM applications a
            JOIN offers o ON a.offer_id = o.id
            WHERE a.id = :id
        ");
        $stmt->execute(['id' => $applicationId]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$data) return;

        $messages = [
            'received'    => "Votre candidature pour « {$data['offer_title']} » a bien été reçue.",
            'in_progress' => "Votre candidature pour « {$data['offer_title']} » est en cours d'examen.",
            'accepted'    => "🎉 Félicitations ! Votre candidature pour « {$data['offer_title']} » a été acceptée.",
            'rejected'    => "Votre candidature pour « {$data['offer_title']} » n'a pas été retenue cette fois.",
        ];

        $titles = [
            'received'    => 'Candidature reçue',
            'in_progress' => 'Candidature en cours d\'examen',
            'accepted'    => 'Candidature acceptée ✅',
            'rejected'    => 'Candidature non retenue',
        ];

        if (!isset($messages[$newStatus])) return;

        $this->create(
            $data['student_id'],
            $titles[$newStatus],
            $messages[$newStatus],
            'application',
            $applicationId
        );
    }

    /**
     * Notifie tous les étudiants actifs quand une nouvelle offre est publiée.
     * Appelé dans : views/recruiter/offer_create.php
     */
    public function notifyNewOffer(int $offerId): void
    {
        $stmt = $this->db->prepare("
            SELECT o.title, rp.company_name
            FROM offers o
            JOIN recruiter_profiles rp ON o.recruiter_id = rp.user_id
            WHERE o.id = :id
        ");
        $stmt->execute(['id' => $offerId]);
        $offer = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$offer) return;

        // Récupérer tous les étudiants actifs
        $students = $this->db->query(
            "SELECT id FROM users WHERE role = 'student' AND is_active = 1"
        )->fetchAll(PDO::FETCH_COLUMN);

        if (empty($students)) return;

        // Insertion en masse
        $placeholders = implode(',', array_fill(0, count($students), '(?,?,?,?,?)'));
        $values = [];
        foreach ($students as $studentId) {
            $values[] = $studentId;
            $values[] = 'Nouvelle offre disponible';
            $values[] = "« {$offer['title']} » chez {$offer['company_name']} — Postulez maintenant !";
            $values[] = 'offer';
            $values[] = $offerId;
        }
        $this->db->prepare(
            "INSERT INTO notifications (user_id, title, message, related_type, related_id)
             VALUES $placeholders"
        )->execute($values);
    }

    /**
     * Notifie le recruteur que son offre a expiré.
     * Peut être appelé par un cron ou lors du chargement du dashboard.
     */
    public function notifyExpiredOffer(int $offerId): void
    {
        $stmt = $this->db->prepare("
            SELECT o.title, o.recruiter_id
            FROM offers o WHERE o.id = :id
        ");
        $stmt->execute(['id' => $offerId]);
        $offer = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$offer) return;

        // Vérifier qu'on n'a pas déjà envoyé cette notif
        $stmt = $this->db->prepare("
            SELECT id FROM notifications
            WHERE user_id = :uid AND related_type = 'offer'
              AND related_id = :oid AND title = 'Offre expirée'
            LIMIT 1
        ");
        $stmt->execute(['uid' => $offer['recruiter_id'], 'oid' => $offerId]);
        if ($stmt->fetch()) return; // déjà notifié

        $this->create(
            $offer['recruiter_id'],
            'Offre expirée',
            "Votre offre « {$offer['title']} » a expiré et n'est plus visible par les étudiants.",
            'offer',
            $offerId
        );
    }

    // =========================================================
    //  LECTURE
    // =========================================================

    /**
     * Récupère toutes les notifications d'un utilisateur (les + récentes d'abord).
     */
    public function getByUser(int $userId, int $limit = 20): array
    {
        $stmt = $this->db->prepare("
            SELECT * FROM notifications
            WHERE user_id = :user_id
            ORDER BY created_at DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':limit',   $limit,  PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Compte les notifications non lues d'un utilisateur.
     */
    public function countUnread(int $userId): int
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) FROM notifications
            WHERE user_id = :user_id AND is_read = 0
        ");
        $stmt->execute(['user_id' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Récupère uniquement les notifications non lues.
     */
    public function getUnread(int $userId): array
    {
        $stmt = $this->db->prepare("
            SELECT * FROM notifications
            WHERE user_id = :user_id AND is_read = 0
            ORDER BY created_at DESC
        ");
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // =========================================================
    //  MISE À JOUR
    // =========================================================

    /**
     * Marque une notification spécifique comme lue.
     */
    public function markAsRead(int $notifId, int $userId): bool
    {
        $stmt = $this->db->prepare("
            UPDATE notifications
            SET is_read = 1
            WHERE id = :id AND user_id = :user_id
        ");
        $stmt->execute(['id' => $notifId, 'user_id' => $userId]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Marque TOUTES les notifications d'un utilisateur comme lues.
     */
    public function markAllAsRead(int $userId): void
    {
        $stmt = $this->db->prepare("
            UPDATE notifications SET is_read = 1
            WHERE user_id = :user_id AND is_read = 0
        ");
        $stmt->execute(['user_id' => $userId]);
    }

    // =========================================================
    //  SUPPRESSION
    // =========================================================

    /**
     * Supprime une notification (appartenant à l'utilisateur).
     */
    public function delete(int $notifId, int $userId): bool
    {
        $stmt = $this->db->prepare("
            DELETE FROM notifications
            WHERE id = :id AND user_id = :user_id
        ");
        $stmt->execute(['id' => $notifId, 'user_id' => $userId]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Supprime toutes les notifications lues d'un utilisateur.
     */
    public function deleteAllRead(int $userId): void
    {
        $stmt = $this->db->prepare("
            DELETE FROM notifications
            WHERE user_id = :user_id AND is_read = 1
        ");
        $stmt->execute(['user_id' => $userId]);
    }

    // =========================================================
    //  HELPER STATIQUE (usage rapide sans instancier la classe)
    // =========================================================

    /**
     * Crée et envoie une notification directement depuis n'importe quelle vue.
     *
     * Usage :
     *   Notification::send($db, $userId, 'Titre', 'Message', 'application', $appId);
     */
    public static function send(
        PDO    $db,
        int    $userId,
        string $title,
        string $message,
        string $relatedType = 'system',
        ?int   $relatedId   = null
    ): void {
        $stmt = $db->prepare("
            INSERT INTO notifications (user_id, title, message, related_type, related_id)
            VALUES (:user_id, :title, :message, :related_type, :related_id)
        ");
        $stmt->execute([
            'user_id'      => $userId,
            'title'        => $title,
            'message'      => $message,
            'related_type' => $relatedType,
            'related_id'   => $relatedId,
        ]);
    }
}
