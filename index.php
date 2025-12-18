<?php
require_once 'config/config.php';
requireLogin();

$db = getDB();
$userId = $_SESSION['user_id'];
$role = getUserRole();

$pageTitle = 'Dashboard';
include 'includes/header.php';

// Get statistics based on role
if (isAdmin()) {
    // Admin stats
    $totalUsers = $db->query("SELECT COUNT(*) FROM users WHERE role != 'admin'")->fetchColumn();
    $totalDrivers = $db->query("SELECT COUNT(*) FROM users WHERE role = 'driver'")->fetchColumn();
    $totalTrips = $db->query("SELECT COUNT(*) FROM trips")->fetchColumn();
    $pendingTrips = $db->query("SELECT COUNT(*) FROM trips WHERE status IN ('assigned', 'in_progress', 'completed')")->fetchColumn();
    $totalRevenue = $db->query("SELECT SUM(fare_amount) FROM trips WHERE status = 'approved'")->fetchColumn() ?: 0;
    $adminEarnings = $db->query("SELECT SUM(amount) FROM commissions WHERE commission_type = 'admin'")->fetchColumn() ?: 0;
} elseif (isDriver()) {
    // Driver stats
    $myTrips = $db->prepare("SELECT COUNT(*) FROM trips WHERE driver_id = ?");
    $myTrips->execute([$userId]);
    $totalTrips = $myTrips->fetchColumn();
    
    $pendingTrips = $db->prepare("SELECT COUNT(*) FROM trips WHERE driver_id = ? AND status IN ('assigned', 'in_progress', 'completed')");
    $pendingTrips->execute([$userId]);
    $pendingTrips = $pendingTrips->fetchColumn();
    
    $totalEarnings = $db->prepare("SELECT SUM(driver_payout) FROM trips WHERE driver_id = ? AND status = 'approved'");
    $totalEarnings->execute([$userId]);
    $totalEarnings = $totalEarnings->fetchColumn() ?: 0;
    
    $referralEarnings = $db->prepare("SELECT SUM(amount) FROM commissions WHERE recipient_id = ? AND commission_type = 'referral'");
    $referralEarnings->execute([$userId]);
    $referralEarnings = $referralEarnings->fetchColumn() ?: 0;
    
    $totalRevenue = $totalEarnings + $referralEarnings;
} else {
    // Referrer stats
    $referredDrivers = $db->prepare("SELECT COUNT(*) FROM users WHERE referrer_id = ?");
    $referredDrivers->execute([$userId]);
    $referredDrivers = $referredDrivers->fetchColumn();
    
    $totalCommissions = $db->prepare("SELECT SUM(amount) FROM commissions WHERE recipient_id = ? AND commission_type = 'referral'");
    $totalCommissions->execute([$userId]);
    $totalCommissions = $totalCommissions->fetchColumn() ?: 0;
    
    $totalTrips = $db->prepare("
        SELECT COUNT(*) FROM trips t
        INNER JOIN users u ON t.driver_id = u.id
        WHERE u.referrer_id = ? AND t.status = 'approved'
    ");
    $totalTrips->execute([$userId]);
    $totalTrips = $totalTrips->fetchColumn();
}
?>

<div class="page-header">
    <h2><i class="bi bi-house-door-fill"></i> Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</h2>
    <p><?php echo ucfirst($role); ?> Dashboard</p>
</div>

<?php if (isAdmin()): ?>
    <div class="row">
        <div class="col-md-3 mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <i class="bi bi-people" style="font-size: 2rem; color: var(--primary-color);"></i>
                    <h3 class="mt-2"><?php echo $totalUsers; ?></h3>
                    <p class="text-muted mb-0">Total Users</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <i class="bi bi-car-front" style="font-size: 2rem; color: var(--success-color);"></i>
                    <h3 class="mt-2"><?php echo $totalDrivers; ?></h3>
                    <p class="text-muted mb-0">Total Drivers</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <i class="bi bi-map" style="font-size: 2rem; color: var(--warning-color);"></i>
                    <h3 class="mt-2"><?php echo $totalTrips; ?></h3>
                    <p class="text-muted mb-0">Total Trips</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <i class="bi bi-clock-history" style="font-size: 2rem; color: var(--danger-color);"></i>
                    <h3 class="mt-2"><?php echo $pendingTrips; ?></h3>
                    <p class="text-muted mb-0">Pending Trips</p>
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-6 mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <i class="bi bi-currency-rupee" style="font-size: 2rem; color: var(--success-color);"></i>
                    <h3 class="mt-2"><?php echo formatCurrency($totalRevenue); ?></h3>
                    <p class="text-muted mb-0">Total Revenue</p>
                </div>
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <i class="bi bi-wallet2" style="font-size: 2rem; color: var(--primary-color);"></i>
                    <h3 class="mt-2"><?php echo formatCurrency($adminEarnings); ?></h3>
                    <p class="text-muted mb-0">Admin Earnings</p>
                </div>
            </div>
        </div>
    </div>

<?php elseif (isDriver()): ?>
    <!-- Motivational Banner -->
    <div class="card mb-4" style="background: linear-gradient(135deg, #d97706 0%, #f59e0b 50%, #fbbf24 100%); color: white; border: none;">
        <div class="card-body text-center py-4">
            <h3 class="mb-2"><i class="bi bi-star-fill"></i> Keep Driving, Keep Earning!</h3>
            <p class="mb-0" style="font-size: 1.1rem;">Every trip completed is a step closer to your financial goals. Share your referral link and earn even more!</p>
        </div>
    </div>

    <!-- Lifetime Earnings Highlight -->
    <div class="card mb-4" style="background: linear-gradient(135deg, #d97706 0%, #f59e0b 50%, #fbbf24 100%); border: none;">
        <div class="card-body text-center py-4">
            <h4 class="text-white mb-2"><i class="bi bi-trophy-fill"></i> Lifetime Earnings</h4>
            <h2 class="text-white mb-0" style="font-size: 2.5rem; font-weight: bold;"><?php echo formatCurrency($totalRevenue); ?></h2>
            <p class="text-white mt-2 mb-0">Total earned from trips and referrals since you joined</p>
        </div>
    </div>

    <div class="row">
        <div class="col-md-3 mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <i class="bi bi-map" style="font-size: 2rem; color: var(--primary-color);"></i>
                    <h3 class="mt-2"><?php echo $totalTrips; ?></h3>
                    <p class="text-muted mb-0">My Trips</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <i class="bi bi-clock-history" style="font-size: 2rem; color: var(--warning-color);"></i>
                    <h3 class="mt-2"><?php echo $pendingTrips; ?></h3>
                    <p class="text-muted mb-0">Pending Trips</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <i class="bi bi-wallet2" style="font-size: 2rem; color: var(--success-color);"></i>
                    <h3 class="mt-2"><?php echo formatCurrency($totalEarnings); ?></h3>
                    <p class="text-muted mb-0">Trip Earnings</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <i class="bi bi-person-plus" style="font-size: 2rem; color: var(--primary-color);"></i>
                    <h3 class="mt-2"><?php echo formatCurrency($referralEarnings); ?></h3>
                    <p class="text-muted mb-0">Referral Earnings</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Motivational Quote -->
    <div class="card mt-3" style="background: #fef3c7; border-left: 4px solid #d97706;">
        <div class="card-body">
            <blockquote class="mb-0">
                <p class="mb-2"><i class="bi bi-quote"></i> "Success is not final, failure is not fatal: it is the courage to continue that counts. Every trip you complete and every driver you refer brings you closer to your dreams!"</p>
                <footer class="blockquote-footer">Keep pushing forward!</footer>
            </blockquote>
        </div>
    </div>

<?php else: ?>
    <!-- Motivational Banner -->
    <div class="card mb-4" style="background: linear-gradient(135deg, #d97706 0%, #f59e0b 50%, #fbbf24 100%); color: white; border: none;">
        <div class="card-body text-center py-4">
            <h3 class="mb-2"><i class="bi bi-share-fill"></i> Share More, Earn More!</h3>
            <p class="mb-0" style="font-size: 1.1rem;">Your referral link is your passive income generator. Every driver you refer earns you commission on every trip they complete - for life!</p>
        </div>
    </div>

    <!-- Lifetime Earnings Highlight -->
    <div class="card mb-4" style="background: linear-gradient(135deg, #d97706 0%, #f59e0b 50%, #fbbf24 100%); border: none;">
        <div class="card-body text-center py-4">
            <h4 class="text-white mb-2"><i class="bi bi-trophy-fill"></i> Lifetime Commission Earnings</h4>
            <h2 class="text-white mb-0" style="font-size: 2.5rem; font-weight: bold;"><?php echo formatCurrency($totalCommissions); ?></h2>
            <p class="text-white mt-2 mb-0">Total commission earned from all your referred drivers</p>
        </div>
    </div>

    <div class="row">
        <div class="col-md-4 mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <i class="bi bi-people" style="font-size: 2rem; color: var(--primary-color);"></i>
                    <h3 class="mt-2"><?php echo $referredDrivers; ?></h3>
                    <p class="text-muted mb-0">Referred Drivers</p>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <i class="bi bi-map" style="font-size: 2rem; color: var(--warning-color);"></i>
                    <h3 class="mt-2"><?php echo $totalTrips; ?></h3>
                    <p class="text-muted mb-0">Completed Trips</p>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <i class="bi bi-wallet2" style="font-size: 2rem; color: var(--success-color);"></i>
                    <h3 class="mt-2"><?php echo formatCurrency($totalCommissions); ?></h3>
                    <p class="text-muted mb-0">Total Commissions</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Motivational Quote -->
    <div class="card mt-3" style="background: #fef3c7; border-left: 4px solid #d97706;">
        <div class="card-body">
            <blockquote class="mb-0">
                <p class="mb-2"><i class="bi bi-quote"></i> "The best time to plant a tree was 20 years ago. The second best time is now. Start sharing your referral link today and build your passive income stream!"</p>
                <footer class="blockquote-footer">Your network is your net worth!</footer>
            </blockquote>
        </div>
    </div>
<?php endif; ?>

<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <?php if (isAdmin()): ?>
                        <div class="col-md-3 mb-2">
                            <a href="<?php echo BASE_URL; ?>admin/users.php" class="btn btn-outline-primary w-100">
                                <i class="bi bi-people"></i> Manage Users
                            </a>
                        </div>
                        <div class="col-md-3 mb-2">
                            <a href="<?php echo BASE_URL; ?>admin/trips.php" class="btn btn-outline-primary w-100">
                                <i class="bi bi-map"></i> Manage Trips
                            </a>
                        </div>
                        <div class="col-md-3 mb-2">
                            <a href="<?php echo BASE_URL; ?>admin/reports.php" class="btn btn-outline-primary w-100">
                                <i class="bi bi-graph-up"></i> View Reports
                            </a>
                        </div>
                    <?php elseif (isDriver()): ?>
                        <div class="col-md-4 mb-2">
                            <a href="<?php echo BASE_URL; ?>driver/trips.php" class="btn btn-outline-primary w-100">
                                <i class="bi bi-map"></i> My Trips
                            </a>
                        </div>
                        <div class="col-md-4 mb-2">
                            <a href="<?php echo BASE_URL; ?>driver/earnings.php" class="btn btn-outline-primary w-100">
                                <i class="bi bi-wallet2"></i> View Earnings
                            </a>
                        </div>
                        <div class="col-md-4 mb-2">
                            <a href="<?php echo BASE_URL; ?>referrals.php" class="btn btn-outline-primary w-100">
                                <i class="bi bi-person-plus"></i> Refer Drivers
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="col-md-6 mb-2">
                            <a href="<?php echo BASE_URL; ?>referrals.php" class="btn btn-outline-primary w-100">
                                <i class="bi bi-person-plus"></i> Refer Drivers
                            </a>
                        </div>
                        <div class="col-md-6 mb-2">
                            <a href="<?php echo BASE_URL; ?>referrer/commissions.php" class="btn btn-outline-primary w-100">
                                <i class="bi bi-wallet2"></i> View Commissions
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if (!isAdmin()): ?>
<!-- Share Referral Link Section -->
<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-share"></i> Share Referral Link</h5>
            </div>
            <div class="card-body">
                <p class="text-muted">Share this link with drivers. When they register using your link, they will be automatically linked to you as their referrer.</p>
                
                <?php
                $referralLink = BASE_URL . 'register.php?ref=' . urlencode($_SESSION['username']);
                ?>
                
                <div class="mb-3">
                    <label class="form-label"><strong>Your Referral Link:</strong></label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="dashboardReferralLink" value="<?php echo htmlspecialchars($referralLink); ?>" readonly>
                        <button class="btn btn-primary" type="button" onclick="copyDashboardReferralLink()">
                            <i class="bi bi-clipboard"></i> Copy
                        </button>
                    </div>
                    <small class="text-muted">Click copy button to copy the link</small>
                </div>

                <div class="mb-3">
                    <label class="form-label"><strong>Share via:</strong></label>
                    <div class="d-flex gap-2 flex-wrap">
                        <a href="https://wa.me/?text=<?php echo urlencode('Join as a driver using my referral link: ' . $referralLink); ?>" 
                           target="_blank" class="btn btn-success btn-sm">
                            <i class="bi bi-whatsapp"></i> WhatsApp
                        </a>
                        <a href="mailto:?subject=Driver Referral&body=<?php echo urlencode('Join as a driver using my referral link: ' . $referralLink); ?>" 
                           class="btn btn-primary btn-sm">
                            <i class="bi bi-envelope"></i> Email
                        </a>
                        <button class="btn btn-secondary btn-sm" onclick="shareDashboardLink()">
                            <i class="bi bi-share"></i> Share
                        </button>
                    </div>
                </div>

                <div class="alert alert-info mb-0" data-no-auto-hide>
                    <i class="bi bi-info-circle"></i> <strong>How it works:</strong>
                    <ol class="mb-0 mt-2">
                        <li>Share your referral link with drivers</li>
                        <li>Driver clicks the link and registers</li>
                        <li>They automatically become your referred driver</li>
                        <li>You earn <strong><?php echo REFERRAL_COMMISSION_PERCENT; ?>% commission</strong> on every trip they complete</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function copyDashboardReferralLink() {
    const linkInput = document.getElementById('dashboardReferralLink');
    linkInput.select();
    linkInput.setSelectionRange(0, 99999); // For mobile devices
    
    try {
        navigator.clipboard.writeText(linkInput.value);
        alert('Referral link copied to clipboard!');
    } catch (err) {
        // Fallback for older browsers
        document.execCommand('copy');
        alert('Referral link copied to clipboard!');
    }
}

function shareDashboardLink() {
    const link = document.getElementById('dashboardReferralLink').value;
    if (navigator.share) {
        navigator.share({
            title: 'Driver Referral Link',
            text: 'Join as a driver using my referral link',
            url: link
        }).catch(err => console.log('Error sharing', err));
    } else {
        copyDashboardReferralLink();
    }
}
</script>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>

