<?php
require_once '../config/config.php';
requireAdmin();

$db = getDB();
$pageTitle = 'Trip Management';
include '../includes/header.php';

// Handle trip actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_trip'])) {
        $driver_id = intval($_POST['driver_id']);
        $pickup = trim($_POST['pickup_location']);
        $destination = trim($_POST['destination']);
        $trip_date = $_POST['trip_date'];
        
        $stmt = $db->prepare("
            INSERT INTO trips (driver_id, pickup_location, destination, trip_date, assigned_by)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$driver_id, $pickup, $destination, $trip_date, $_SESSION['user_id']]);
    } elseif (isset($_POST['update_status'])) {
        $trip_id = intval($_POST['trip_id']);
        $status = $_POST['status'];
        $stmt = $db->prepare("UPDATE trips SET status = ? WHERE id = ?");
        $stmt->execute([$status, $trip_id]);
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
                status = CASE WHEN status = 'assigned' THEN 'completed' ELSE status END
            WHERE id = ?
        ");
        $stmt->execute([$fare, $_SESSION['user_id'], $trip_id]);
        
        // Audit log
        $audit = $db->prepare("
            INSERT INTO fare_audit_log (trip_id, old_fare, new_fare, changed_by, change_reason)
            VALUES (?, ?, ?, ?, 'Admin entered/updated fare')
        ");
        $audit->execute([$trip_id, $oldFareValue, $fare, $_SESSION['user_id']]);
    } elseif (isset($_POST['approve_fare'])) {
        $trip_id = intval($_POST['trip_id']);
        require_once '../classes/CommissionCalculator.php';
        $calculator = new CommissionCalculator();
        
        $stmt = $db->prepare("
            UPDATE trips 
            SET status = 'approved', 
                fare_approved_by = ?, 
                fare_approved_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$_SESSION['user_id'], $trip_id]);
        
        // Calculate commissions
        $calculator->calculateCommissions($trip_id);
    }
}

// Get all trips
$trips = $db->query("
    SELECT t.*, 
           u.full_name as driver_name,
           u.username as driver_username,
           (SELECT full_name FROM users WHERE id = t.assigned_by) as assigned_by_name
    FROM trips t
    INNER JOIN users u ON t.driver_id = u.id
    ORDER BY t.created_at DESC
")->fetchAll();

// Get drivers for dropdown
$drivers = $db->query("SELECT id, username, full_name FROM users WHERE role = 'driver' AND is_active = 1 ORDER BY full_name")->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-map"></i> Trip Management</h2>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTripModal">
        <i class="bi bi-plus-circle"></i> Assign New Trip
    </button>
</div>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-map-fill"></i> All Trips</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th><i class="bi bi-hash"></i> ID</th>
                        <th><i class="bi bi-person-badge"></i> Driver</th>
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
                            <td><i class="bi bi-person text-primary"></i> <?php echo htmlspecialchars($trip['driver_name']); ?></td>
                            <td><i class="bi bi-geo-alt text-success"></i> <?php echo htmlspecialchars($trip['pickup_location']); ?></td>
                            <td><i class="bi bi-geo-alt-fill text-danger"></i> <?php echo htmlspecialchars($trip['destination']); ?></td>
                            <td><i class="bi bi-calendar-event text-info"></i> <?php echo formatDate($trip['trip_date']); ?></td>
                            <td><i class="bi bi-cash-coin text-success"></i> <?php echo formatCurrency($trip['fare_amount']); ?></td>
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
                                    <?php if ($trip['status'] === 'completed' && $trip['fare_amount'] > 0): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="trip_id" value="<?php echo $trip['id']; ?>">
                                            <button type="submit" name="approve_fare" class="btn btn-success">
                                                <i class="bi bi-check-circle"></i> Approve Fare
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <button type="button" class="btn btn-primary btn-sm" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#enterFareModal<?php echo $trip['id']; ?>">
                                            <i class="bi bi-<?php echo $trip['fare_amount'] > 0 ? 'pencil' : 'currency-rupee'; ?>"></i> <?php echo $trip['fare_amount'] > 0 ? 'Edit Fare' : 'Enter Fare'; ?>
                                        </button>
                                        <button type="button" class="btn btn-secondary btn-sm" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#editTripModal<?php echo $trip['id']; ?>">
                                            <i class="bi bi-pencil-square"></i> Edit Trip
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>

                        <!-- Enter Fare Modal -->
                        <div class="modal fade" id="enterFareModal<?php echo $trip['id']; ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-currency-rupee"></i> Enter/Edit Fare Amount</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
                                    <form method="POST">
                                        <div class="modal-body">
                                            <input type="hidden" name="trip_id" value="<?php echo $trip['id']; ?>">
                                            <div class="mb-3">
                                                <label class="form-label">Fare Amount (₹) <span class="text-danger">*</span></label>
                                                <input type="number" step="0.01" min="0" class="form-control" 
                                                       name="fare_amount" value="<?php echo $trip['fare_amount']; ?>" required>
                                                <small class="text-muted">Enter the trip fare amount</small>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" name="enter_fare" class="btn btn-primary">Save Fare</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- Edit Trip Modal -->
                        <div class="modal fade" id="editTripModal<?php echo $trip['id']; ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-pencil-square"></i> Edit Trip</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
                                    <form method="POST">
                                        <div class="modal-body">
                                            <input type="hidden" name="trip_id" value="<?php echo $trip['id']; ?>">
                                            <div class="mb-3">
                                                <label class="form-label">Status</label>
                                                <select class="form-select" name="status">
                                                    <option value="assigned" <?php echo $trip['status'] === 'assigned' ? 'selected' : ''; ?>>Assigned</option>
                                                    <option value="in_progress" <?php echo $trip['status'] === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                                                    <option value="completed" <?php echo $trip['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" name="update_status" class="btn btn-primary">Update Status</button>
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

<!-- Add Trip Modal -->
<div class="modal fade" id="addTripModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Assign New Trip</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Driver <span class="text-danger">*</span></label>
                        <select class="form-select" name="driver_id" required>
                            <option value="">Select Driver</option>
                            <?php foreach ($drivers as $driver): ?>
                                <option value="<?php echo $driver['id']; ?>">
                                    <?php echo htmlspecialchars($driver['full_name'] . ' (' . $driver['username'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Pickup Location <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="pickup_location" required maxlength="255">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Destination <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="destination" required maxlength="255">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Trip Date <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" name="trip_date" required value="<?php echo date('Y-m-d'); ?>">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="create_trip" class="btn btn-primary">Assign Trip</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

