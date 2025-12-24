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

<style>
    .trips-hero {
        background: linear-gradient(135deg, #8B0000 0%, #a52a2a 30%, #d97706 60%, #f59e0b 80%, #fef3c7 100%);
        border-radius: 20px;
        padding: 30px;
        color: white;
        margin-bottom: 30px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        position: relative;
        overflow: hidden;
    }
    .trips-hero::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -50%;
        width: 200%;
        height: 200%;
        background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
        animation: rotate 20s linear infinite;
    }
    .trips-hero .content {
        position: relative;
        z-index: 1;
    }
</style>

<!-- Hero Section -->
<?php
$pendingCount = $db->prepare("SELECT COUNT(*) FROM trips WHERE driver_id = ? AND status IN ('assigned', 'in_progress', 'completed')");
$pendingCount->execute([$userId]);
$pendingCount = $pendingCount->fetchColumn();
?>
<?php if ($pendingCount > 0): ?>
<div class="trips-hero">
    <div class="content">
        <h2 class="mb-2" style="font-size: 2rem; font-weight: 700; text-shadow: 0 2px 10px rgba(0,0,0,0.3);">
            <i class="bi bi-clock-history"></i> आपके <?php echo $pendingCount; ?> सफर लंबित हैं!
        </h2>
        <p class="mb-0" style="font-size: 1.1rem; opacity: 0.95;">उन्हें पूरा करें और कमाई करें। हर सफर आपको अपने वित्तीय लक्ष्यों के करीब लाता है!</p>
    </div>
</div>
<?php else: ?>
<div class="trips-hero">
    <div class="content text-center">
        <h2 class="mb-2" style="font-size: 2rem; font-weight: 700; text-shadow: 0 2px 10px rgba(0,0,0,0.3);">
            <i class="bi bi-star-fill"></i> बहुत बढ़िया!
        </h2>
        <p class="mb-0" style="font-size: 1.1rem; opacity: 0.95;">आपके सभी सफर पूरे हो गए हैं। उत्कृष्ट काम जारी रखें और कमाई करते रहें!</p>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header" style="background: linear-gradient(135deg, #3b82f6, #2563eb); color: white; border: none;">
        <h5 class="mb-0"><i class="bi bi-list-ul"></i> सफर सूची</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th><i class="bi bi-hash"></i> ID</th>
                        <th><i class="bi bi-geo-alt"></i> पिकअप</th>
                        <th><i class="bi bi-geo-alt-fill"></i> गंतव्य</th>
                        <th><i class="bi bi-calendar"></i> तारीख</th>
                        <th><i class="bi bi-currency-rupee"></i> किराया</th>
                        <th><i class="bi bi-info-circle"></i> स्थिति</th>
                        <th><i class="bi bi-gear"></i> कार्रवाई</th>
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
                                    <i class="bi bi-dash-circle text-muted"></i> <span class="text-muted">दर्ज नहीं</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="status-badge status-<?php echo $trip['status']; ?>">
                                    <i class="bi bi-<?php 
                                        echo $trip['status'] === 'assigned' ? 'clock' : 
                                            ($trip['status'] === 'in_progress' ? 'arrow-right-circle' : 
                                            ($trip['status'] === 'completed' ? 'check-circle' : 'check-circle-fill')); 
                                    ?>"></i> <?php 
                                    $statusText = [
                                        'assigned' => 'नियुक्त',
                                        'in_progress' => 'चल रहा है',
                                        'completed' => 'पूर्ण',
                                        'approved' => 'स्वीकृत'
                                    ];
                                    echo $statusText[$trip['status']] ?? ucfirst(str_replace('_', ' ', $trip['status']));
                                    ?>
                                </span>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <?php if ($trip['status'] === 'assigned'): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="trip_id" value="<?php echo $trip['id']; ?>">
                                            <button type="submit" name="update_status" value="in_progress" class="btn btn-warning">
                                                <i class="bi bi-play-circle"></i> सफर शुरू करें
                                            </button>
                                        </form>
                                    <?php elseif ($trip['status'] === 'in_progress'): ?>
                                        <button type="button" class="btn btn-success" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#completeTripModal<?php echo $trip['id']; ?>">
                                            <i class="bi bi-check-circle"></i> पूरा करें
                                        </button>
                                    <?php elseif ($trip['status'] === 'completed' && $trip['fare_amount'] == 0): ?>
                                        <button type="button" class="btn btn-primary" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#enterFareModal<?php echo $trip['id']; ?>">
                                            <i class="bi bi-currency-rupee"></i> किराया दर्ज करें
                                        </button>
                                    <?php elseif ($trip['status'] === 'approved'): ?>
                                        <span class="badge bg-success"><i class="bi bi-check-circle-fill"></i> स्वीकृत</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>

                        <!-- Enter Fare Modal -->
                        <div class="modal fade" id="enterFareModal<?php echo $trip['id']; ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title"><i class="bi bi-currency-rupee"></i> किराया राशि दर्ज करें</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="POST">
                                        <div class="modal-body">
                                            <input type="hidden" name="trip_id" value="<?php echo $trip['id']; ?>">
                                            <div class="mb-3">
                                                <label class="form-label">किराया राशि (₹) <span class="text-danger">*</span></label>
                                                <input type="number" step="0.01" min="0" class="form-control" name="fare_amount" required>
                                                <small class="text-muted">किराया एडमिन की स्वीकृति के अधीन होगा</small>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">रद्द करें</button>
                                            <button type="submit" name="enter_fare" class="btn btn-primary">किराया जमा करें</button>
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
                                        <h5 class="modal-title"><i class="bi bi-check-circle-fill"></i> सफर पूरा करें</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="POST">
                                        <div class="modal-body">
                                            <input type="hidden" name="trip_id" value="<?php echo $trip['id']; ?>">
                                            <p>क्या इस सफर को पूर्ण के रूप में चिह्नित करें?</p>
                                            <p><strong>मार्ग:</strong> <?php echo htmlspecialchars($trip['pickup_location']); ?> → <?php echo htmlspecialchars($trip['destination']); ?></p>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">रद्द करें</button>
                                            <button type="submit" name="update_status" value="completed" class="btn btn-success">सफर पूरा करें</button>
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

