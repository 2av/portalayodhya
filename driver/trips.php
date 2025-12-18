<?php
require_once '../config/config.php';
requireRole('driver');

$db = getDB();
$userId = $_SESSION['user_id'];
$pageTitle = 'My Trips';
include '../includes/header.php';

// Handle trip actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_status'])) {
        $trip_id = intval($_POST['trip_id']);
        $status = $_POST['status'];
        $stmt = $db->prepare("UPDATE trips SET status = ? WHERE id = ? AND driver_id = ?");
        $stmt->execute([$status, $trip_id, $userId]);
    } elseif (isset($_POST['enter_fare'])) {
        $trip_id = intval($_POST['trip_id']);
        $fare = floatval($_POST['fare_amount']);
        
        // Log fare change
        $oldFare = $db->prepare("SELECT fare_amount FROM trips WHERE id = ?");
        $oldFare->execute([$trip_id]);
        $oldFareValue = $oldFare->fetchColumn();
        
        $stmt = $db->prepare("
            UPDATE trips 
            SET fare_amount = ?, 
                fare_entered_by = ?,
                status = 'completed'
            WHERE id = ? AND driver_id = ?
        ");
        $stmt->execute([$fare, $userId, $trip_id, $userId]);
        
        // Audit log
        $audit = $db->prepare("
            INSERT INTO fare_audit_log (trip_id, old_fare, new_fare, changed_by, change_reason)
            VALUES (?, ?, ?, ?, 'Driver entered fare')
        ");
        $audit->execute([$trip_id, $oldFareValue, $fare, $userId]);
    }
}

// Get driver's trips
$trips = $db->prepare("
    SELECT t.*, 
           (SELECT full_name FROM users WHERE id = t.assigned_by) as assigned_by_name
    FROM trips t
    WHERE t.driver_id = ?
    ORDER BY t.trip_date DESC, t.created_at DESC
");
$trips->execute([$userId]);
$trips = $trips->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-map"></i> My Trips</h2>
</div>

<!-- Motivational Banner -->
<?php
$pendingCount = $db->prepare("SELECT COUNT(*) FROM trips WHERE driver_id = ? AND status IN ('assigned', 'in_progress', 'completed')");
$pendingCount->execute([$userId]);
$pendingCount = $pendingCount->fetchColumn();
?>
<?php if ($pendingCount > 0): ?>
<div class="card mb-4" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none;">
    <div class="card-body py-3">
        <h5 class="mb-1"><i class="bi bi-check-circle"></i> You have <?php echo $pendingCount; ?> trip<?php echo $pendingCount != 1 ? 's' : ''; ?> waiting!</h5>
        <p class="mb-0">Complete them to earn your payout. Every trip completed brings you closer to your financial goals!</p>
    </div>
</div>
<?php else: ?>
<div class="card mb-4" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; border: none;">
    <div class="card-body py-3 text-center">
        <h5 class="mb-1"><i class="bi bi-star"></i> Great Job!</h5>
        <p class="mb-0">All your trips are completed. Keep up the excellent work and continue earning!</p>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-list-ul"></i> Trip List</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th><i class="bi bi-hash"></i> ID</th>
                        <th><i class="bi bi-geo-alt"></i> Pickup</th>
                        <th><i class="bi bi-geo-alt-fill"></i> Destination</th>
                        <th><i class="bi bi-calendar"></i> Date</th>
                        <th><i class="bi bi-currency-rupee"></i> Fare</th>
                        <th><i class="bi bi-info-circle"></i> Status</th>
                        <th><i class="bi bi-gear"></i> Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($trips as $trip): ?>
                        <tr>
                            <td><?php echo $trip['id']; ?></td>
                            <td><i class="bi bi-geo-alt text-success"></i> <?php echo htmlspecialchars($trip['pickup_location']); ?></td>
                            <td><i class="bi bi-geo-alt-fill text-danger"></i> <?php echo htmlspecialchars($trip['destination']); ?></td>
                            <td><i class="bi bi-calendar-event text-info"></i> <?php echo formatDate($trip['trip_date']); ?></td>
                            <td>
                                <?php if ($trip['fare_amount'] > 0): ?>
                                    <i class="bi bi-cash-coin text-success"></i> <?php echo formatCurrency($trip['fare_amount']); ?>
                                <?php else: ?>
                                    <i class="bi bi-dash-circle text-muted"></i> <span class="text-muted">Not entered</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="status-badge status-<?php echo $trip['status']; ?>">
                                    <i class="bi bi-<?php 
                                        echo $trip['status'] === 'assigned' ? 'clock' : 
                                            ($trip['status'] === 'in_progress' ? 'arrow-right-circle' : 
                                            ($trip['status'] === 'completed' ? 'check-circle' : 'check-circle-fill')); 
                                    ?>"></i> <?php echo ucfirst(str_replace('_', ' ', $trip['status'])); ?>
                                </span>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <?php if ($trip['status'] === 'assigned'): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="trip_id" value="<?php echo $trip['id']; ?>">
                                            <button type="submit" name="update_status" value="in_progress" class="btn btn-warning">
                                                <i class="bi bi-play-circle"></i> Start Trip
                                            </button>
                                        </form>
                                    <?php elseif ($trip['status'] === 'in_progress'): ?>
                                        <button type="button" class="btn btn-success" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#completeTripModal<?php echo $trip['id']; ?>">
                                            <i class="bi bi-check-circle"></i> Complete
                                        </button>
                                    <?php elseif ($trip['status'] === 'completed' && $trip['fare_amount'] == 0): ?>
                                        <button type="button" class="btn btn-primary" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#enterFareModal<?php echo $trip['id']; ?>">
                                            <i class="bi bi-currency-rupee"></i> Enter Fare
                                        </button>
                                    <?php elseif ($trip['status'] === 'approved'): ?>
                                        <span class="badge bg-success"><i class="bi bi-check-circle-fill"></i> Approved</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>

                        <!-- Enter Fare Modal -->
                        <div class="modal fade" id="enterFareModal<?php echo $trip['id']; ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title"><i class="bi bi-currency-rupee"></i> Enter Fare Amount</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="POST">
                                        <div class="modal-body">
                                            <input type="hidden" name="trip_id" value="<?php echo $trip['id']; ?>">
                                            <div class="mb-3">
                                                <label class="form-label">Fare Amount (₹) <span class="text-danger">*</span></label>
                                                <input type="number" step="0.01" min="0" class="form-control" name="fare_amount" required>
                                                <small class="text-muted">Fare will be subject to admin approval</small>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" name="enter_fare" class="btn btn-primary">Submit Fare</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- Complete Trip Modal -->
                        <div class="modal fade" id="completeTripModal<?php echo $trip['id']; ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title"><i class="bi bi-check-circle-fill"></i> Complete Trip</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="POST">
                                        <div class="modal-body">
                                            <input type="hidden" name="trip_id" value="<?php echo $trip['id']; ?>">
                                            <p>Mark this trip as completed?</p>
                                            <p><strong>Route:</strong> <?php echo htmlspecialchars($trip['pickup_location']); ?> → <?php echo htmlspecialchars($trip['destination']); ?></p>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" name="update_status" value="completed" class="btn btn-success">Complete Trip</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

