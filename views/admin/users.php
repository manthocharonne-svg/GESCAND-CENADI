<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/icons.php';

requireRole(ROLE_ADMIN);

$db = getDB();

$roleFilter = sanitizeInput($_GET['role'] ?? '');
$search = sanitizeInput($_GET['search'] ?? '');
$statusFilter = sanitizeInput($_GET['status'] ?? '');
$page = max(1, intval($_GET['page'] ?? 1));

$where = ["u.role != 'admin'"];
$params = [];

if (!empty($roleFilter)) {
    $where[] = "u.role = :role";
    $params['role'] = $roleFilter;
}

if (!empty($search)) {
    $where[] = "(u.first_name LIKE :search OR u.last_name LIKE :search OR u.email LIKE :search)";
    $params['search'] = "%$search%";
}

if ($statusFilter === 'active') {
    $where[] = "u.is_active = 1";
} elseif ($statusFilter === 'inactive') {
    $where[] = "u.is_active = 0";
}

$whereClause = implode(' AND ', $where);

$stmt = $db->prepare("SELECT COUNT(*) as total FROM users u WHERE $whereClause");
$stmt->execute($params);
$totalUsers = $stmt->fetch()['total'];

$pagination = calculatePagination($totalUsers, $page);

$stmt = $db->prepare("
    SELECT u.*,
           CASE 
               WHEN u.role = 'student' THEN sp.university
               WHEN u.role = 'recruiter' THEN rp.company_name
               ELSE NULL
           END as extra_info,
           CASE 
               WHEN u.role = 'student' THEN (SELECT COUNT(*) FROM applications WHERE student_id = u.id)
               WHEN u.role = 'recruiter' THEN (SELECT COUNT(*) FROM offers WHERE recruiter_id = u.id)
               ELSE 0
           END as activity_count
    FROM users u
    LEFT JOIN student_profiles sp ON u.id = sp.user_id AND u.role = 'student'
    LEFT JOIN recruiter_profiles rp ON u.id = rp.user_id AND u.role = 'recruiter'
    WHERE $whereClause
    ORDER BY u.created_at DESC
    LIMIT {$pagination['items_per_page']} OFFSET {$pagination['offset']}
");
$stmt->execute($params);
$users = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $userId = intval($_POST['user_id'] ?? 0);
    if ($userId && $action) {
        if ($action === 'toggle_status') {
            $stmt = $db->prepare("UPDATE users SET is_active = NOT is_active WHERE id = :id AND role != 'admin'");
            $stmt->execute(['id' => $userId]);
            setFlashMessage(MSG_SUCCESS, "Statut mis à jour.");
        } elseif ($action === 'delete') {
            $stmt = $db->prepare("DELETE FROM users WHERE id = :id AND role != 'admin'");
            $stmt->execute(['id' => $userId]);
            setFlashMessage(MSG_SUCCESS, "Utilisateur supprimé.");
        }
        redirect($_SERVER['PHP_SELF'] . '?' . http_build_query($_GET));
    }
}

$pageTitle = 'Gestion des utilisateurs';
include __DIR__ . '/../layouts/header.php';
include __DIR__ . '/../layouts/navbar.php';
?>

<div class="mb-8">
    <h1 class="mb-1">Gestion des utilisateurs</h1>
    <p class="text-muted">Gérez les comptes étudiants et recruteurs de la plateforme.</p>
</div>

<div class="card mb-6">
    <form method="GET" action="" class="flex gap-4 items-end flex-wrap">
        <div class="form-group mb-0" style="flex: 1; min-width: 200px;">
            <label class="form-label">Rechercher</label>
            <input type="text" name="search" value="<?= escape($search) ?>" placeholder="Nom, email..." class="form-control">
        </div>
        <div class="form-group mb-0" style="width: 150px;">
            <label class="form-label">Type</label>
            <select name="role" class="form-control">
                <option value="">Tous</option>
                <option value="student" <?= $roleFilter === 'student' ? 'selected' : '' ?>>Étudiants</option>
                <option value="recruiter" <?= $roleFilter === 'recruiter' ? 'selected' : '' ?>>Recruteurs</option>
            </select>
        </div>
        <div class="form-group mb-0" style="width: 150px;">
            <label class="form-label">Statut</label>
            <select name="status" class="form-control">
                <option value="">Tous</option>
                <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Actifs</option>
                <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Inactifs</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Filtrer</button>
    </form>
</div>

<div class="table-container">
    <table>
        <thead>
            <tr>
                <th>Utilisateur</th>
                <th>Type</th>
                <th>Contact</th>
                <th>Activité</th>
                <th>Statut</th>
                <th class="text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $user): ?>
                <tr>
                    <td>
                        <div class="flex items-center gap-3">
                            <div class="avatar" style="width: 32px; height: 32px; font-size: 12px;">
                                <?= strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1)) ?>
                            </div>
                            <div>
                                <div class="font-bold text-white"><?= escape($user['first_name'] . ' ' . $user['last_name']) ?></div>
                                <div class="text-xs text-muted"><?= escape($user['extra_info']) ?></div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="badge <?= $user['role'] === 'student' ? 'badge-info' : 'badge-success' ?>">
                            <?= $user['role'] === 'student' ? '🎓 Étudiant' : '💼 Recruteur' ?>
                        </span>
                    </td>
                    <td>
                        <div class="text-sm text-white"><?= escape($user['email']) ?></div>
                        <div class="text-xs text-muted"><?= escape($user['phone']) ?></div>
                    </td>
                    <td class="text-sm text-muted">
                        <?= $user['activity_count'] ?> <?= $user['role'] === 'student' ? 'candidature(s)' : 'offre(s)' ?>
                    </td>
                    <td>
                        <span class="badge <?= $user['is_active'] ? 'badge-success' : 'badge-danger' ?>">
                            <?= $user['is_active'] ? 'Actif' : 'Inactif' ?>
                        </span>
                    </td>
                    <td class="text-right">
                        <div class="flex justify-end gap-2">
                            <form method="POST" onsubmit="return confirm('Changer le statut ?')">
                                <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                <input type="hidden" name="action" value="toggle_status">
                                <button type="submit" class="btn btn-secondary btn-sm">Statut</button>
                            </form>
                            <form method="POST" onsubmit="return confirm('Supprimer définitivement ?')">
                                <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                <input type="hidden" name="action" value="delete">
                                <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
