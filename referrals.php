<?php
require_once 'config/config.php';
requireLogin();

$db = getDB();
$userId = $_SESSION['user_id'];
$pageTitle = 'Refer Drivers';
include 'includes/header.php';

// No longer handling registration here - drivers register themselves via referral link

// Get referred drivers
$referredDrivers = $db->prepare("
    SELECT u.*, 
           (SELECT COUNT(*) FROM trips WHERE driver_id = u.id AND status = 'approved') as completed_trips,
           (SELECT SUM(amount) FROM commissions WHERE recipient_id = ? AND trip_id IN 
               (SELECT id FROM trips WHERE driver_id = u.id)) as commission_earned
    FROM users u
    WHERE u.referrer_id = ?
    ORDER BY u.created_at DESC
");
$referredDrivers->execute([$userId, $userId]);
$referredDrivers = $referredDrivers->fetchAll();

// Get referral stats
$totalReferred = count($referredDrivers);
$totalCommission = $db->prepare("
    SELECT SUM(amount) FROM commissions 
    WHERE recipient_id = ? AND commission_type = 'referral'
");
$totalCommission->execute([$userId]);
$totalCommission = $totalCommission->fetchColumn() ?: 0;
?>

<div class="row mb-4">
    <div class="col-12">
        <h2><i class="bi bi-person-plus"></i> Refer Drivers</h2>
    </div>
</div>

<!-- Motivational Banner -->
<div class="card mb-4" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; border: none;">
    <div class="card-body py-4">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h3 class="mb-2"><i class="bi bi-rocket-takeoff"></i> Turn Your Network Into Income!</h3>
                <p class="mb-0" style="font-size: 1.1rem;">Every driver you refer earns you <strong>2% commission</strong> on every trip they complete - forever! Share your link and watch your passive income grow.</p>
            </div>
            <div class="col-md-4 text-center">
                <h2 class="mb-0" style="font-size: 2.5rem; font-weight: bold;"><?php echo formatCurrency($totalCommission); ?></h2>
                <p class="mb-0">Lifetime Earnings</p>
            </div>
        </div>
    </div>
</div>

<!-- Earnings Potential Card -->
<div class="card mb-4" style="background: #fff3cd; border-left: 4px solid #ffc107;">
    <div class="card-body">
        <h5 class="card-title"><i class="bi bi-calculator"></i> Calculate Your Potential Earnings</h5>
        <p class="mb-2">Imagine referring <strong>10 drivers</strong>, each completing <strong>50 trips</strong> per month at an average of <strong>₹500 per trip</strong>:</p>
        <div class="row">
            <div class="col-md-6">
                <ul>
                    <li>Total trips per month: <strong>500 trips</strong></li>
                    <li>Total revenue: <strong>₹2,50,000</strong></li>
                </ul>
            </div>
            <div class="col-md-6">
                <ul>
                    <li>Your commission (2%): <strong>₹5,000/month</strong></li>
                    <li>Annual earnings: <strong>₹60,000/year</strong></li>
                </ul>
            </div>
        </div>
        <p class="mb-0 mt-2"><strong>Start sharing today and build your passive income stream!</strong></p>
    </div>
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
                <i class="bi bi-wallet2" style="font-size: 2rem; color: var(--success-color);"></i>
                <h3 class="mt-2"><?php echo formatCurrency($totalCommission); ?></h3>
                <p class="text-muted mb-0">Total Commission</p>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="card text-center bg-light">
            <div class="card-body">
                <i class="bi bi-info-circle" style="font-size: 2rem; color: var(--primary-color);"></i>
                <p class="mt-2 mb-0"><strong>Your Referral Code:</strong></p>
                <h4 class="text-primary"><?php echo htmlspecialchars($_SESSION['username']); ?></h4>
                <small class="text-muted">Share this with drivers to refer them</small>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6 mb-3">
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
                        <input type="text" class="form-control" id="referralLink" value="<?php echo htmlspecialchars($referralLink); ?>" readonly>
                        <button class="btn btn-primary" type="button" onclick="copyReferralLink()">
                            <i class="bi bi-clipboard"></i> Copy
                        </button>
                    </div>
                    <small class="text-muted">Click copy button to copy the link</small>
                </div>

                <div class="mb-3">
                    <label class="form-label"><strong>Or Share via:</strong></label>
                    <div class="d-flex gap-2 flex-wrap">
                        <a href="https://wa.me/?text=<?php echo urlencode('Join as a driver using my referral link: ' . $referralLink); ?>" 
                           target="_blank" class="btn btn-success btn-sm">
                            <i class="bi bi-whatsapp"></i> WhatsApp
                        </a>
                        <a href="mailto:?subject=Driver Referral&body=<?php echo urlencode('Join as a driver using my referral link: ' . $referralLink); ?>" 
                           class="btn btn-primary btn-sm">
                            <i class="bi bi-envelope"></i> Email
                        </a>
                        <button class="btn btn-secondary btn-sm" onclick="shareLink()">
                            <i class="bi bi-share"></i> Share
                        </button>
                    </div>
                </div>

                <div class="alert alert-info" data-no-auto-hide>
                    <i class="bi bi-info-circle"></i> <strong>How it works:</strong>
                    <ol class="mb-0 mt-2">
                        <li>Share your referral link with drivers</li>
                        <li>Driver clicks the link and registers</li>
                        <li>They automatically become your referred driver</li>
                        <li>You earn commission on their completed trips</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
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
                                <th><i class="bi bi-calendar-plus"></i> Joined</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($referredDrivers)): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">
                                        <i class="bi bi-inbox" style="font-size: 2rem; opacity: 0.5;"></i><br>
                                        No referred drivers yet
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($referredDrivers as $driver): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($driver['full_name']); ?></td>
                                        <td><?php echo $driver['completed_trips']; ?></td>
                                        <td><?php echo formatCurrency($driver['commission_earned']); ?></td>
                                        <td><small><?php echo formatDate($driver['created_at']); ?></small></td>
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

<script>
function copyReferralLink() {
    const linkInput = document.getElementById('referralLink');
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

function shareLink() {
    const link = document.getElementById('referralLink').value;
    if (navigator.share) {
        navigator.share({
            title: 'Driver Referral Link',
            text: 'Join as a driver using my referral link',
            url: link
        }).catch(err => console.log('Error sharing', err));
    } else {
        copyReferralLink();
    }
}
</script>

<?php include 'includes/footer.php'; ?>

