<?php
require_once '../config/config.php';
requireRole('driver');

$db = getDB();
$userId = $_SESSION['user_id'];
$pageTitle = 'My Earnings';
include '../includes/header.php';

// Get trip earnings
$tripEarnings = $db->prepare("
    SELECT t.*, 
           (SELECT full_name FROM users WHERE id = t.assigned_by) as assigned_by_name
    FROM trips t
    WHERE t.driver_id = ? AND t.status = 'approved'
    ORDER BY t.fare_approved_at DESC
");
$tripEarnings->execute([$userId]);
$tripEarnings = $tripEarnings->fetchAll();

// Get referral earnings
$referralEarnings = $db->prepare("
    SELECT c.*, 
           t.pickup_location, t.destination, t.fare_amount,
           u.full_name as referred_driver_name
    FROM commissions c
    INNER JOIN trips t ON c.trip_id = t.id
    INNER JOIN users u ON t.driver_id = u.id
    WHERE c.recipient_id = ? AND c.commission_type = 'referral'
    ORDER BY c.created_at DESC
");
$referralEarnings->execute([$userId]);
$referralEarnings = $referralEarnings->fetchAll();

// Calculate totals
$totalTripEarnings = array_sum(array_column($tripEarnings, 'driver_payout'));
$totalReferralEarnings = array_sum(array_column($referralEarnings, 'amount'));
$totalEarnings = $totalTripEarnings + $totalReferralEarnings;
?>

<div class="row mb-4">
    <div class="col-12">
        <h2><i class="bi bi-wallet2"></i> My Earnings</h2>
    </div>
</div>

<!-- Motivational Banner -->
<div class="card mb-4" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none;">
    <div class="card-body text-center py-4">
        <h3 class="mb-2"><i class="bi bi-trophy-fill"></i> Your Lifetime Earnings</h3>
        <h2 class="mb-0" style="font-size: 3rem; font-weight: bold;"><?php echo formatCurrency($totalEarnings); ?></h2>
        <p class="mt-2 mb-0" style="font-size: 1.1rem;">Keep completing trips and referring drivers to grow your earnings!</p>
    </div>
</div>

<!-- Motivational Message -->
<div class="alert alert-info mb-4" style="border-left: 4px solid var(--primary-color);" data-no-auto-hide>
    <h5 class="alert-heading"><i class="bi bi-lightbulb"></i> Pro Tip!</h5>
    <p class="mb-0">Did you know? You can earn from both trips AND referrals! Share your referral link with other drivers and earn 2% commission on every trip they complete - for their entire career!</p>
    <hr>
    <a href="<?php echo BASE_URL; ?>referrals.php" class="btn btn-primary btn-sm">
        <i class="bi bi-share"></i> Share Your Referral Link Now
    </a>
</div>

<div class="row">
    <div class="col-md-4 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <i class="bi bi-currency-rupee" style="font-size: 2rem; color: var(--success-color);"></i>
                <h3 class="mt-2"><?php echo formatCurrency($totalTripEarnings); ?></h3>
                <p class="text-muted mb-0">Trip Earnings</p>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <i class="bi bi-person-plus" style="font-size: 2rem; color: var(--primary-color);"></i>
                <h3 class="mt-2"><?php echo formatCurrency($totalReferralEarnings); ?></h3>
                <p class="text-muted mb-0">Referral Earnings</p>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <i class="bi bi-wallet2" style="font-size: 2rem; color: var(--success-color);"></i>
                <h3 class="mt-2"><?php echo formatCurrency($totalEarnings); ?></h3>
                <p class="text-muted mb-0">Total Earnings</p>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-map-fill"></i> Trip Earnings</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th><i class="bi bi-map"></i> Trip</th>
                                <th><i class="bi bi-currency-rupee"></i> Fare</th>
                                <th><i class="bi bi-wallet2"></i> Payout</th>
                                <th><i class="bi bi-calendar"></i> Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tripEarnings as $trip): ?>
                                <tr>
                                    <td>
                                        <small>
                                            <?php echo htmlspecialchars($trip['pickup_location']); ?> → 
                                            <?php echo htmlspecialchars($trip['destination']); ?>
                                        </small>
                                    </td>
                                    <td><?php echo formatCurrency($trip['fare_amount']); ?></td>
                                    <td><strong><?php echo formatCurrency($trip['driver_payout']); ?></strong></td>
                                    <td><small><?php echo formatDate($trip['fare_approved_at']); ?></small></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6 mb-3">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-person-plus-fill"></i> Referral Earnings</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th><i class="bi bi-person"></i> Referred Driver</th>
                                <th><i class="bi bi-map"></i> Trip</th>
                                <th><i class="bi bi-cash-coin"></i> Commission</th>
                                <th><i class="bi bi-calendar"></i> Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($referralEarnings as $comm): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($comm['referred_driver_name']); ?></td>
                                    <td>
                                        <small>
                                            <?php echo htmlspecialchars($comm['pickup_location']); ?> → 
                                            <?php echo htmlspecialchars($comm['destination']); ?>
                                        </small>
                                    </td>
                                    <td><strong><?php echo formatCurrency($comm['amount']); ?></strong></td>
                                    <td><small><?php echo formatDate($comm['created_at']); ?></small></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

