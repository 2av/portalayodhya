<?php
require_once '../config/config.php';
requireAdmin();

$db = getDB();
$driverId = intval($_GET['id'] ?? 0);

if (!$driverId) {
    header('Location: ' . BASE_URL . 'admin/users.php');
    exit;
}

// Get driver user info
$stmt = $db->prepare("
    SELECT u.*, 
           (SELECT username FROM users WHERE id = u.referrer_id) as referrer_name
    FROM users u
    WHERE u.id = ? AND u.role = 'driver'
");
$stmt->execute([$driverId]);
$user = $stmt->fetch();

if (!$user) {
    header('Location: ' . BASE_URL . 'admin/users.php');
    exit;
}

// Get driver vehicle details
$stmt = $db->prepare("SELECT * FROM drivers WHERE user_id = ?");
$stmt->execute([$driverId]);
$driver = $stmt->fetch();

// Get driver statistics
$stmt = $db->prepare("
    SELECT 
        COUNT(*) as total_trips,
        SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as completed_trips,
        SUM(CASE WHEN status = 'approved' THEN driver_payout ELSE 0 END) as total_earnings,
        SUM(CASE WHEN status = 'approved' THEN fare_amount ELSE 0 END) as total_revenue
    FROM trips
    WHERE driver_id = ?
");
$stmt->execute([$driverId]);
$stats = $stmt->fetch();

$pageTitle = 'Driver Details';
include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-person-badge"></i> Driver Details</h2>
    <a href="<?php echo BASE_URL; ?>admin/users.php" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Back to Users
    </a>
</div>

<div class="row">
    <!-- Driver Information -->
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-person-circle"></i> Personal Information</h5>
            </div>
            <div class="card-body">
                <div class="text-center mb-3">
                    <?php if ($driver && !empty($driver['profile_photo'])): ?>
                        <img src="<?php echo BASE_URL; ?>admin/show_driver_image.php?driver_id=<?php echo $driverId; ?>&type=profile" 
                             alt="Profile Photo" 
                             class="img-thumbnail rounded-circle" 
                             style="width: 150px; height: 150px; object-fit: cover;">
                    <?php else: ?>
                        <div class="bg-light rounded-circle d-inline-flex align-items-center justify-content-center" 
                             style="width: 150px; height: 150px;">
                            <i class="bi bi-person" style="font-size: 4rem; color: #ccc;"></i>
                        </div>
                    <?php endif; ?>
                </div>
                <table class="table table-borderless">
                    <tr>
                        <th width="40%"><i class="bi bi-person"></i> Full Name:</th>
                        <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                    </tr>
                    <tr>
                        <th><i class="bi bi-person-badge"></i> Username:</th>
                        <td><?php echo htmlspecialchars($user['username']); ?></td>
                    </tr>
                    <tr>
                        <th><i class="bi bi-envelope"></i> Email:</th>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                    </tr>
                    <tr>
                        <th><i class="bi bi-telephone"></i> Phone:</th>
                        <td><?php echo htmlspecialchars($user['phone'] ?? 'N/A'); ?></td>
                    </tr>
                    <tr>
                        <th><i class="bi bi-person-plus"></i> Referrer:</th>
                        <td>
                            <?php if ($user['referrer_name']): ?>
                                <i class="bi bi-person-check text-primary"></i> <?php echo htmlspecialchars($user['referrer_name']); ?>
                            <?php else: ?>
                                <span class="text-muted">No referrer</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <th><i class="bi bi-circle-fill"></i> Status:</th>
                        <td>
                            <span class="badge bg-<?php echo $user['is_active'] ? 'success' : 'danger'; ?>">
                                <i class="bi bi-<?php echo $user['is_active'] ? 'check-circle' : 'x-circle'; ?>"></i> 
                                <?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <th><i class="bi bi-calendar"></i> Joined:</th>
                        <td><?php echo formatDate($user['created_at']); ?></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>

    <!-- Vehicle Information -->
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-car-front"></i> Vehicle Information</h5>
            </div>
            <div class="card-body">
                <?php if ($driver): ?>
                    <table class="table table-borderless">
                        <tr>
                            <th width="40%"><i class="bi bi-car-front"></i> Vehicle Type:</th>
                            <td><?php echo htmlspecialchars($driver['vehicle_type'] ?? 'N/A'); ?></td>
                        </tr>
                        <tr>
                            <th><i class="bi bi-gear"></i> Vehicle Model:</th>
                            <td><?php echo htmlspecialchars($driver['vehicle_model'] ?? 'N/A'); ?></td>
                        </tr>
                        <tr>
                            <th><i class="bi bi-123"></i> Vehicle Number:</th>
                            <td><?php echo htmlspecialchars($driver['vehicle_number'] ?? 'N/A'); ?></td>
                        </tr>
                        <tr>
                            <th><i class="bi bi-card-text"></i> License Number:</th>
                            <td><?php echo htmlspecialchars($driver['license_number'] ?? 'N/A'); ?></td>
                        </tr>
                        <tr>
                            <th><i class="bi bi-calendar-event"></i> License Expiry:</th>
                            <td>
                                <?php if ($driver['license_expiry']): ?>
                                    <?php 
                                    $expiry = new DateTime($driver['license_expiry']);
                                    $now = new DateTime();
                                    $isExpired = $expiry < $now;
                                    $daysLeft = $now->diff($expiry)->days;
                                    ?>
                                    <?php echo formatDate($driver['license_expiry']); ?>
                                    <?php if ($isExpired): ?>
                                        <span class="badge bg-danger ms-2">Expired</span>
                                    <?php elseif ($daysLeft <= 30): ?>
                                        <span class="badge bg-warning ms-2">Expires Soon</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-muted">N/A</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    </table>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i> No vehicle information available yet.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Photos Section -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-images"></i> Driver Photos & Documents</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <div class="card h-100">
                            <div class="card-header text-center bg-primary text-white">
                                <i class="bi bi-person"></i> Profile Photo
                            </div>
                            <div class="card-body text-center">
                                <?php if ($driver && !empty($driver['profile_photo'])): ?>
                                    <img src="<?php echo BASE_URL; ?>admin/show_driver_image.php?driver_id=<?php echo $driverId; ?>&type=profile" 
                                         alt="Profile" 
                                         class="img-fluid rounded" 
                                         style="max-height: 200px; cursor: pointer;"
                                         onclick="showImageModal('<?php echo BASE_URL; ?>admin/show_driver_image.php?driver_id=<?php echo $driverId; ?>&type=profile', 'Profile Photo')">
                                <?php else: ?>
                                    <div class="bg-light p-4 rounded">
                                        <i class="bi bi-person" style="font-size: 3rem; color: #ccc;"></i>
                                        <p class="text-muted mt-2 mb-0">No photo</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card h-100">
                            <div class="card-header text-center bg-success text-white">
                                <i class="bi bi-car-front"></i> Vehicle Photo
                            </div>
                            <div class="card-body text-center">
                                <?php if ($driver && !empty($driver['vehicle_photo'])): ?>
                                    <img src="<?php echo BASE_URL; ?>admin/show_driver_image.php?driver_id=<?php echo $driverId; ?>&type=vehicle" 
                                         alt="Vehicle" 
                                         class="img-fluid rounded" 
                                         style="max-height: 200px; cursor: pointer;"
                                         onclick="showImageModal('<?php echo BASE_URL; ?>admin/show_driver_image.php?driver_id=<?php echo $driverId; ?>&type=vehicle', 'Vehicle Photo')">
                                <?php else: ?>
                                    <div class="bg-light p-4 rounded">
                                        <i class="bi bi-car-front" style="font-size: 3rem; color: #ccc;"></i>
                                        <p class="text-muted mt-2 mb-0">No photo</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card h-100">
                            <div class="card-header text-center bg-warning text-white">
                                <i class="bi bi-file-earmark-text"></i> RC Document
                            </div>
                            <div class="card-body text-center">
                                <?php if ($driver && !empty($driver['rc_photo'])): ?>
                                    <img src="<?php echo BASE_URL; ?>admin/show_driver_image.php?driver_id=<?php echo $driverId; ?>&type=rc" 
                                         alt="RC Document" 
                                         class="img-fluid rounded" 
                                         style="max-height: 200px; cursor: pointer;"
                                         onclick="showImageModal('<?php echo BASE_URL; ?>admin/show_driver_image.php?driver_id=<?php echo $driverId; ?>&type=rc', 'RC Document')">
                                <?php else: ?>
                                    <div class="bg-light p-4 rounded">
                                        <i class="bi bi-file-earmark-text" style="font-size: 3rem; color: #ccc;"></i>
                                        <p class="text-muted mt-2 mb-0">No document</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card h-100">
                            <div class="card-header text-center bg-info text-white">
                                <i class="bi bi-card-text"></i> License Photo
                            </div>
                            <div class="card-body text-center">
                                <?php if ($driver && !empty($driver['license_photo'])): ?>
                                    <img src="<?php echo BASE_URL; ?>admin/show_driver_image.php?driver_id=<?php echo $driverId; ?>&type=license" 
                                         alt="License" 
                                         class="img-fluid rounded" 
                                         style="max-height: 200px; cursor: pointer;"
                                         onclick="showImageModal('<?php echo BASE_URL; ?>admin/show_driver_image.php?driver_id=<?php echo $driverId; ?>&type=license', 'License Photo')">
                                <?php else: ?>
                                    <div class="bg-light p-4 rounded">
                                        <i class="bi bi-card-text" style="font-size: 3rem; color: #ccc;"></i>
                                        <p class="text-muted mt-2 mb-0">No photo</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Statistics -->
<?php if ($stats): ?>
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-graph-up"></i> Driver Statistics</h5>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-md-3">
                        <div class="p-3 bg-light rounded">
                            <h3 class="text-primary mb-1"><?php echo $stats['total_trips'] ?? 0; ?></h3>
                            <p class="mb-0 text-muted"><i class="bi bi-map"></i> Total Trips</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="p-3 bg-light rounded">
                            <h3 class="text-success mb-1"><?php echo $stats['completed_trips'] ?? 0; ?></h3>
                            <p class="mb-0 text-muted"><i class="bi bi-check-circle"></i> Completed</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="p-3 bg-light rounded">
                            <h3 class="text-info mb-1"><?php echo formatCurrency($stats['total_earnings'] ?? 0); ?></h3>
                            <p class="mb-0 text-muted"><i class="bi bi-wallet2"></i> Total Earnings</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="p-3 bg-light rounded">
                            <h3 class="text-warning mb-1"><?php echo formatCurrency($stats['total_revenue'] ?? 0); ?></h3>
                            <p class="mb-0 text-muted"><i class="bi bi-cash-coin"></i> Total Revenue</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Image Modal -->
<div class="modal fade" id="imageModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="imageModalTitle">Image</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <img id="modalImage" src="" alt="" class="img-fluid">
            </div>
        </div>
    </div>
</div>

<script>
function showImageModal(imageUrl, title) {
    document.getElementById('imageModalTitle').textContent = title;
    document.getElementById('modalImage').src = imageUrl;
    const modal = new bootstrap.Modal(document.getElementById('imageModal'));
    modal.show();
}
</script>

<?php include '../includes/footer.php'; ?>

