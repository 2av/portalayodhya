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

<style>
    .earnings-hero {
        background: linear-gradient(135deg, #8B0000 0%, #a52a2a 30%, #d97706 60%, #f59e0b 80%, #fef3c7 100%);
        border-radius: 20px;
        padding: 40px 30px;
        color: white;
        margin-bottom: 30px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        position: relative;
        overflow: hidden;
    }
    .earnings-hero::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -50%;
        width: 200%;
        height: 200%;
        background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
        animation: rotate 20s linear infinite;
    }
    .earnings-hero .content {
        position: relative;
        z-index: 1;
    }
</style>

<!-- Hero Section -->
<div class="earnings-hero">
    <div class="content text-center">
        <h2 class="mb-3" style="font-size: 2.5rem; font-weight: 700; text-shadow: 0 2px 10px rgba(0,0,0,0.3);">
            <i class="bi bi-wallet2-fill"></i> आपकी कमाई
        </h2>
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div style="background: rgba(255,255,255,0.15); backdrop-filter: blur(10px); border-radius: 15px; padding: 25px;">
                    <h3 class="mb-2" style="font-size: 1.5rem; font-weight: 600;">कुल कमाई</h3>
                    <h1 class="mb-0" style="font-size: 3.5rem; font-weight: 700; text-shadow: 0 2px 10px rgba(0,0,0,0.3);">
                        <?php echo formatCurrency($totalEarnings); ?>
                    </h1>
                    <p class="mt-2 mb-0" style="opacity: 0.9;">सफर पूरे करते रहें और ड्राइवर जोड़कर कमाई बढ़ाएं!</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Motivational Message -->
<div class="alert alert-info mb-4" style="border-left: 4px solid var(--primary-color);" data-no-auto-hide>
    <h5 class="alert-heading"><i class="bi bi-lightbulb-fill"></i> महत्वपूर्ण सुझाव!</h5>
    <p class="mb-0">क्या आप जानते हैं? आप सफर और रेफरल दोनों से कमाई कर सकते हैं! अपना रेफरल लिंक अन्य ड्राइवरों के साथ शेयर करें और उनके हर सफर पर 2% कमीशन कमाएं - उनके पूरे करियर के लिए!</p>
    <hr>
    <a href="<?php echo BASE_URL; ?>referrals.php" class="btn btn-primary btn-sm">
        <i class="bi bi-share"></i> अभी अपना रेफरल लिंक शेयर करें
    </a>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-md-4 mb-4">
        <div class="stat-card">
            <div class="stat-card-icon success">
                <i class="bi bi-currency-rupee"></i>
            </div>
            <div class="stat-card-value"><?php echo formatCurrency($totalTripEarnings); ?></div>
            <p class="stat-card-label">सफर से कमाई</p>
            <small class="text-muted">स्वीकृत सफर</small>
        </div>
    </div>
    <div class="col-md-4 mb-4">
        <div class="stat-card">
            <div class="stat-card-icon primary">
                <i class="bi bi-person-plus-fill"></i>
            </div>
            <div class="stat-card-value"><?php echo formatCurrency($totalReferralEarnings); ?></div>
            <p class="stat-card-label">रेफरल से कमाई</p>
            <small class="text-muted">जुड़े ड्राइवरों से</small>
        </div>
    </div>
    <div class="col-md-4 mb-4">
        <div class="stat-card">
            <div class="stat-card-icon warning">
                <i class="bi bi-wallet2-fill"></i>
            </div>
            <div class="stat-card-value"><?php echo formatCurrency($totalEarnings); ?></div>
            <p class="stat-card-label">कुल कमाई</p>
            <small class="text-muted">सभी स्रोत</small>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        <div class="card">
            <div class="card-header" style="background: linear-gradient(135deg, #10b981, #059669); color: white; border: none;">
                <h5 class="mb-0"><i class="bi bi-map-fill"></i> सफर से कमाई</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th><i class="bi bi-map"></i> सफर</th>
                                <th><i class="bi bi-currency-rupee"></i> किराया</th>
                                <th><i class="bi bi-wallet2"></i> भुगतान</th>
                                <th><i class="bi bi-calendar"></i> तारीख</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($tripEarnings)): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">
                                        <i class="bi bi-inbox" style="font-size: 2rem; opacity: 0.5;"></i><br>
                                        अभी तक कोई कमाई नहीं
                                    </td>
                                </tr>
                            <?php else: ?>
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
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6 mb-3">
        <div class="card">
            <div class="card-header" style="background: linear-gradient(135deg, #3b82f6, #2563eb); color: white; border: none;">
                <h5 class="mb-0"><i class="bi bi-person-plus-fill"></i> रेफरल से कमाई</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th><i class="bi bi-person"></i> जुड़ा ड्राइवर</th>
                                <th><i class="bi bi-map"></i> सफर</th>
                                <th><i class="bi bi-cash-coin"></i> कमीशन</th>
                                <th><i class="bi bi-calendar"></i> तारीख</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($referralEarnings)): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">
                                        <i class="bi bi-inbox" style="font-size: 2rem; opacity: 0.5;"></i><br>
                                        अभी तक कोई रेफरल कमाई नहीं
                                    </td>
                                </tr>
                            <?php else: ?>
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
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

