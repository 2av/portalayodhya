<?php
require_once '../config/config.php';
requireLogin();

$db = getDB();
$userId = $_SESSION['user_id'];
$pageTitle = 'My Commissions';
include '../includes/header.php';

// Get referral commissions
$commissions = $db->prepare("
    SELECT c.*, 
           t.pickup_location, t.destination, t.fare_amount, t.trip_date,
           u.full_name as referred_driver_name, u.username as referred_driver_username
    FROM commissions c
    INNER JOIN trips t ON c.trip_id = t.id
    INNER JOIN users u ON t.driver_id = u.id
    WHERE c.recipient_id = ? AND c.commission_type = 'referral'
    ORDER BY c.created_at DESC
");
$commissions->execute([$userId]);
$commissions = $commissions->fetchAll();

// Get referred drivers
$referredDrivers = $db->prepare("
    SELECT u.*, 
           (SELECT COUNT(*) FROM trips WHERE driver_id = u.id AND status = 'approved') as completed_trips,
           (SELECT SUM(amount) FROM commissions WHERE recipient_id = ? AND trip_id IN 
               (SELECT id FROM trips WHERE driver_id = u.id)) as total_commission
    FROM users u
    WHERE u.referrer_id = ?
    ORDER BY u.created_at DESC
");
$referredDrivers->execute([$userId, $userId]);
$referredDrivers = $referredDrivers->fetchAll();

// Calculate totals
$totalCommission = array_sum(array_column($commissions, 'amount'));
$totalReferred = count($referredDrivers);
?>

<div class="row mb-4">
    <div class="col-12">
        <h2><i class="bi bi-wallet2"></i> My Commissions</h2>
    </div>
</div>

<!-- Motivational Banner -->
<div class="card mb-4" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; border: none;">
    <div class="card-body text-center py-4">
        <h3 class="mb-2"><i class="bi bi-trophy-fill"></i> Your Lifetime Commission Earnings</h3>
        <h2 class="mb-0" style="font-size: 3rem; font-weight: bold;"><?php echo formatCurrency($totalCommission); ?></h2>
        <p class="mt-2 mb-0" style="font-size: 1.1rem;">Earned from <?php echo $totalReferred; ?> referred driver<?php echo $totalReferred != 1 ? 's' : ''; ?> - and growing!</p>
    </div>
</div>

<!-- Motivational Message -->
<div class="alert alert-success mb-4" style="border-left: 4px solid var(--success-color);" data-no-auto-hide>
    <h5 class="alert-heading"><i class="bi bi-rocket-takeoff"></i> Build Your Passive Income!</h5>
    <p class="mb-2"><strong>How it works:</strong></p>
    <ul class="mb-2">
        <li>Share your referral link with drivers</li>
        <li>They register and complete trips</li>
        <li>You earn <strong>2% commission</strong> on every trip they complete</li>
        <li>Earnings continue for their entire career!</li>
    </ul>
    <hr>
    <a href="<?php echo BASE_URL; ?>referrals.php" class="btn btn-success btn-sm">
        <i class="bi bi-share"></i> Share Your Referral Link
    </a>
</div>

<div class="row">
    <div class="col-md-4 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <i class="bi bi-people" style="font-size: 2rem; color: var(--primary-color);"></i>
                <h3 class="mt-2"><?php echo $totalReferred; ?></h3>
                <p class="text-muted mb-0">Referred Drivers</p>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <i class="bi bi-currency-rupee" style="font-size: 2rem; color: var(--success-color);"></i>
                <h3 class="mt-2"><?php echo formatCurrency($totalCommission); ?></h3>
                <p class="text-muted mb-0">Total Commission</p>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <i class="bi bi-percent" style="font-size: 2rem; color: var(--warning-color);"></i>
                <h3 class="mt-2"><?php echo REFERRAL_COMMISSION_PERCENT; ?>%</h3>
                <p class="text-muted mb-0">Commission Rate</p>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-people-fill"></i> Referred Drivers</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th><i class="bi bi-person"></i> Name</th>
                                <th><i class="bi bi-map"></i> Trips</th>
                                <th><i class="bi bi-cash-coin"></i> Commission</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($referredDrivers)): ?>
                                <tr>
                                    <td colspan="3" class="text-center text-muted py-4">
                                        <i class="bi bi-inbox" style="font-size: 2rem; opacity: 0.5;"></i><br>
                                        No referred drivers yet
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($referredDrivers as $driver): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($driver['full_name']); ?></td>
                                        <td><?php echo $driver['completed_trips']; ?></td>
                                        <td><strong><?php echo formatCurrency($driver['total_commission']); ?></strong></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6 mb-3">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-clock-history"></i> Commission History</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th><i class="bi bi-calendar"></i> Date</th>
                                <th><i class="bi bi-person-badge"></i> Driver</th>
                                <th><i class="bi bi-map"></i> Trip</th>
                                <th><i class="bi bi-currency-rupee"></i> Commission</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($commissions)): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">
                                        <i class="bi bi-wallet" style="font-size: 2rem; opacity: 0.5;"></i><br>
                                        No commissions yet
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($commissions as $comm): ?>
                                    <tr>
                                        <td><small><?php echo formatDate($comm['created_at']); ?></small></td>
                                        <td><?php echo htmlspecialchars($comm['referred_driver_name']); ?></td>
                                        <td>
                                            <small>
                                                <?php echo htmlspecialchars($comm['pickup_location']); ?> → 
                                                <?php echo htmlspecialchars($comm['destination']); ?>
                                            </small>
                                        </td>
                                        <td><strong><?php echo formatCurrency($comm['amount']); ?></strong></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

