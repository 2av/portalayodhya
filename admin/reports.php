<?php
require_once '../config/config.php';
requireAdmin();

$db = getDB();
$pageTitle = 'Reports & Analytics';
include '../includes/header.php';

// Get statistics
$totalRevenue = $db->query("SELECT SUM(fare_amount) FROM trips WHERE status = 'approved'")->fetchColumn() ?: 0;
$adminCommission = $db->query("SELECT SUM(amount) FROM commissions WHERE commission_type = 'admin'")->fetchColumn() ?: 0;
$referralCommission = $db->query("SELECT SUM(amount) FROM commissions WHERE commission_type = 'referral'")->fetchColumn() ?: 0;
$driverPayouts = $db->query("SELECT SUM(driver_payout) FROM trips WHERE status = 'approved'")->fetchColumn() ?: 0;

// Top referrers
$topReferrers = $db->query("
    SELECT u.id, u.full_name, u.username,
           COUNT(DISTINCT r.referred_driver_id) as drivers_referred,
           SUM(c.amount) as total_commission
    FROM users u
    LEFT JOIN referrals r ON u.id = r.referrer_id
    LEFT JOIN commissions c ON u.id = c.recipient_id AND c.commission_type = 'referral'
    WHERE u.role IN ('referrer', 'driver')
    GROUP BY u.id
    HAVING total_commission > 0
    ORDER BY total_commission DESC
    LIMIT 10
")->fetchAll();

// Top drivers
$topDrivers = $db->query("
    SELECT u.id, u.full_name, u.username,
           COUNT(t.id) as total_trips,
           SUM(t.driver_payout) as total_earnings
    FROM users u
    INNER JOIN trips t ON u.id = t.driver_id
    WHERE u.role = 'driver' AND t.status = 'approved'
    GROUP BY u.id
    ORDER BY total_earnings DESC
    LIMIT 10
")->fetchAll();

// Recent commissions
$recentCommissions = $db->query("
    SELECT c.*, 
           u.full_name as recipient_name,
           t.pickup_location, t.destination, t.fare_amount
    FROM commissions c
    INNER JOIN users u ON c.recipient_id = u.id
    INNER JOIN trips t ON c.trip_id = t.id
    ORDER BY c.created_at DESC
    LIMIT 20
")->fetchAll();
?>

<div class="row mb-4">
    <div class="col-12">
        <h2><i class="bi bi-graph-up"></i> Reports & Analytics</h2>
    </div>
</div>

<div class="row">
    <div class="col-md-3 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <i class="bi bi-currency-rupee" style="font-size: 2rem; color: var(--success-color);"></i>
                <h4 class="mt-2"><?php echo formatCurrency($totalRevenue); ?></h4>
                <p class="text-muted mb-0">Total Revenue</p>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <i class="bi bi-wallet2" style="font-size: 2rem; color: var(--primary-color);"></i>
                <h4 class="mt-2"><?php echo formatCurrency($adminCommission); ?></h4>
                <p class="text-muted mb-0">Admin Commission</p>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <i class="bi bi-person-plus" style="font-size: 2rem; color: var(--warning-color);"></i>
                <h4 class="mt-2"><?php echo formatCurrency($referralCommission); ?></h4>
                <p class="text-muted mb-0">Referral Commission</p>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <i class="bi bi-cash" style="font-size: 2rem; color: var(--success-color);"></i>
                <h4 class="mt-2"><?php echo formatCurrency($driverPayouts); ?></h4>
                <p class="text-muted mb-0">Driver Payouts</p>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-trophy-fill"></i> Top Referrers</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th><i class="bi bi-person"></i> Name</th>
                                <th><i class="bi bi-people"></i> Drivers</th>
                                <th><i class="bi bi-cash-coin"></i> Commission</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($topReferrers as $ref): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($ref['full_name']); ?></td>
                                    <td><?php echo $ref['drivers_referred']; ?></td>
                                    <td><?php echo formatCurrency($ref['total_commission']); ?></td>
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
                <h5 class="mb-0"><i class="bi bi-trophy-fill"></i> Top Drivers</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th><i class="bi bi-person-badge"></i> Name</th>
                                <th><i class="bi bi-map"></i> Trips</th>
                                <th><i class="bi bi-wallet2"></i> Earnings</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($topDrivers as $driver): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($driver['full_name']); ?></td>
                                    <td><?php echo $driver['total_trips']; ?></td>
                                    <td><?php echo formatCurrency($driver['total_earnings']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-receipt"></i> Recent Commission Transactions</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th><i class="bi bi-calendar"></i> Date</th>
                                <th><i class="bi bi-person"></i> Recipient</th>
                                <th><i class="bi bi-tag"></i> Type</th>
                                <th><i class="bi bi-map"></i> Trip</th>
                                <th><i class="bi bi-currency-rupee"></i> Fare</th>
                                <th><i class="bi bi-cash-coin"></i> Commission</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentCommissions as $comm): ?>
                                <tr>
                                    <td><?php echo formatDateTime($comm['created_at']); ?></td>
                                    <td><?php echo htmlspecialchars($comm['recipient_name']); ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo $comm['commission_type'] === 'admin' ? 'primary' : 'info'; ?>">
                                            <?php echo ucfirst($comm['commission_type']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php echo htmlspecialchars($comm['pickup_location']); ?> → 
                                        <?php echo htmlspecialchars($comm['destination']); ?>
                                    </td>
                                    <td><?php echo formatCurrency($comm['fare_amount']); ?></td>
                                    <td><?php echo formatCurrency($comm['amount']); ?></td>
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

