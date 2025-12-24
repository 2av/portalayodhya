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

<style>
    .commissions-hero {
        background: linear-gradient(135deg, #8B0000 0%, #a52a2a 30%, #d97706 60%, #f59e0b 80%, #fef3c7 100%);
        border-radius: 20px;
        padding: 40px 30px;
        color: white;
        margin-bottom: 30px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        position: relative;
        overflow: hidden;
    }
    .commissions-hero::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -50%;
        width: 200%;
        height: 200%;
        background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
        animation: rotate 20s linear infinite;
    }
    .commissions-hero .content {
        position: relative;
        z-index: 1;
    }
</style>

<!-- Hero Section -->
<div class="commissions-hero">
    <div class="content text-center">
        <h2 class="mb-3" style="font-size: 2.5rem; font-weight: 700; text-shadow: 0 2px 10px rgba(0,0,0,0.3);">
            <i class="bi bi-wallet2-fill"></i> आपकी कमीशन
        </h2>
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div style="background: rgba(255,255,255,0.15); backdrop-filter: blur(10px); border-radius: 15px; padding: 25px;">
                    <h3 class="mb-2" style="font-size: 1.5rem; font-weight: 600;">कुल कमीशन कमाई</h3>
                    <h1 class="mb-0" style="font-size: 3.5rem; font-weight: 700; text-shadow: 0 2px 10px rgba(0,0,0,0.3);">
                        <?php echo formatCurrency($totalCommission); ?>
                    </h1>
                    <p class="mt-2 mb-0" style="opacity: 0.9;">
                        <?php echo $totalReferred; ?> जुड़े ड्राइवर<?php echo $totalReferred != 1 ? 'ों' : ''; ?> से कमाई - और बढ़ रही है!
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Motivational Message -->
<div class="alert alert-success mb-4" style="border-left: 4px solid var(--success-color);" data-no-auto-hide>
    <h5 class="alert-heading"><i class="bi bi-rocket-takeoff-fill"></i> अपनी निष्क्रिय आय बनाएं!</h5>
    <p class="mb-2"><strong>यह कैसे काम करता है:</strong></p>
    <ul class="mb-2">
        <li>अपना रेफरल लिंक ड्राइवरों के साथ शेयर करें</li>
        <li>वे रजिस्टर करते हैं और सफर पूरे करते हैं</li>
        <li>आप उनके (ड्राइवर) हर सफर पर <strong>2% कमीशन</strong> कमाते हैं</li>
        <li>अगर आपके रेफरल/ड्राइवर ने दूसरा ड्राइवर जोड़ा, तो उस ड्राइवर की हर सफर पर <strong>1% अतिरिक्त कमीशन</strong> मिलता है</li>
        <li>कमाई उनके पूरे करियर के लिए जारी रहती है!</li>
    </ul>
    <hr>
    <a href="<?php echo BASE_URL; ?>referrals.php" class="btn btn-success btn-sm">
        <i class="bi bi-share"></i> अपना रेफरल लिंक शेयर करें
    </a>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-md-4 mb-4">
        <div class="stat-card">
            <div class="stat-card-icon primary">
                <i class="bi bi-people-fill"></i>
            </div>
            <div class="stat-card-value"><?php echo $totalReferred; ?></div>
            <p class="stat-card-label">जुड़े ड्राइवर</p>
            <small class="text-muted">कुल संख्या</small>
        </div>
    </div>
    <div class="col-md-4 mb-4">
        <div class="stat-card">
            <div class="stat-card-icon success">
                <i class="bi bi-currency-rupee"></i>
            </div>
            <div class="stat-card-value"><?php echo formatCurrency($totalCommission); ?></div>
            <p class="stat-card-label">कुल कमीशन</p>
            <small class="text-muted">सभी समय</small>
        </div>
    </div>
    <div class="col-md-4 mb-4">
        <div class="stat-card">
            <div class="stat-card-icon warning">
                <i class="bi bi-percent"></i>
            </div>
            <div class="stat-card-value"><?php echo REFERRAL_COMMISSION_PERCENT; ?>%</div>
            <p class="stat-card-label">कमीशन दर</p>
            <small class="text-muted">प्रति सफर</small>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        <div class="card">
            <div class="card-header" style="background: linear-gradient(135deg, #3b82f6, #2563eb); color: white; border: none;">
                <h5 class="mb-0"><i class="bi bi-people-fill"></i> जुड़े ड्राइवर</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th><i class="bi bi-person"></i> नाम</th>
                                <th><i class="bi bi-map"></i> सफर</th>
                                <th><i class="bi bi-cash-coin"></i> कमीशन</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($referredDrivers)): ?>
                                <tr>
                                    <td colspan="3" class="text-center text-muted py-4">
                                        <i class="bi bi-inbox" style="font-size: 2rem; opacity: 0.5;"></i><br>
                                        अभी तक कोई ड्राइवर नहीं जुड़ा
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
            <div class="card-header" style="background: linear-gradient(135deg, #10b981, #059669); color: white; border: none;">
                <h5 class="mb-0"><i class="bi bi-clock-history"></i> कमीशन इतिहास</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th><i class="bi bi-calendar"></i> तारीख</th>
                                <th><i class="bi bi-person-badge"></i> ड्राइवर</th>
                                <th><i class="bi bi-map"></i> सफर</th>
                                <th><i class="bi bi-currency-rupee"></i> कमीशन</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($commissions)): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">
                                        <i class="bi bi-wallet" style="font-size: 2rem; opacity: 0.5;"></i><br>
                                        अभी तक कोई कमीशन नहीं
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

