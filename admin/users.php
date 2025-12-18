<?php
require_once '../config/config.php';
requireAdmin();

$db = getDB();
$pageTitle = 'User Management';
include '../includes/header.php';

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['toggle_active'])) {
        $userId = intval($_POST['user_id']);
        $stmt = $db->prepare("UPDATE users SET is_active = NOT is_active WHERE id = ?");
        $stmt->execute([$userId]);
    }
}

// Get all users
$users = $db->query("
    SELECT u.*, 
           (SELECT username FROM users WHERE id = u.referrer_id) as referrer_name,
           (SELECT COUNT(*) FROM trips WHERE driver_id = u.id) as total_trips
    FROM users u
    WHERE u.role != 'admin'
    ORDER BY u.created_at DESC
")->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-people"></i> User Management</h2>
    <a href="<?php echo BASE_URL; ?>admin/add_user.php" class="btn btn-primary">
        <i class="bi bi-person-plus"></i> Add New User
    </a>
</div>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-people-fill"></i> All Users</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th><i class="bi bi-hash"></i> ID</th>
                        <th><i class="bi bi-person"></i> Name</th>
                        <th><i class="bi bi-person-badge"></i> Username</th>
                        <th><i class="bi bi-envelope"></i> Email</th>
                        <th><i class="bi bi-shield-check"></i> Role</th>
                        <th><i class="bi bi-person-plus"></i> Referrer</th>
                        <th><i class="bi bi-map"></i> Trips</th>
                        <th><i class="bi bi-circle-fill"></i> Status</th>
                        <th><i class="bi bi-gear"></i> Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo $user['id']; ?></td>
                            <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td>
                                <span class="badge bg-<?php echo $user['role'] === 'driver' ? 'success' : 'info'; ?>">
                                    <i class="bi bi-<?php echo $user['role'] === 'driver' ? 'car-front' : 'person-check'; ?>"></i> <?php echo ucfirst($user['role']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($user['referrer_name']): ?>
                                    <i class="bi bi-person-check text-primary"></i> <?php echo htmlspecialchars($user['referrer_name']); ?>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td><i class="bi bi-map text-info"></i> <?php echo $user['total_trips']; ?></td>
                            <td>
                                <span class="badge bg-<?php echo $user['is_active'] ? 'success' : 'danger'; ?>">
                                    <i class="bi bi-<?php echo $user['is_active'] ? 'check-circle' : 'x-circle'; ?>"></i> <?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($user['role'] === 'driver'): ?>
                                    <a href="<?php echo BASE_URL; ?>admin/driver_details.php?id=<?php echo $user['id']; ?>" 
                                       class="btn btn-sm btn-info" title="View Driver Details">
                                        <i class="bi bi-eye"></i> View Details
                                    </a>
                                <?php endif; ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <button type="submit" name="toggle_active" class="btn btn-sm btn-<?php echo $user['is_active'] ? 'warning' : 'success'; ?>">
                                        <i class="bi bi-<?php echo $user['is_active'] ? 'pause-circle' : 'play-circle'; ?>"></i> <?php echo $user['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

