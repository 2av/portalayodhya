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

// Get this month's commission
$thisMonthCommission = $db->prepare("
    SELECT SUM(amount) FROM commissions 
    WHERE recipient_id = ? AND commission_type = 'referral'
    AND MONTH(created_at) = MONTH(CURRENT_DATE()) 
    AND YEAR(created_at) = YEAR(CURRENT_DATE())
");
$thisMonthCommission->execute([$userId]);
$thisMonthCommission = $thisMonthCommission->fetchColumn() ?: 0;

// Get total trips from referred drivers
$totalTripsFromReferred = $db->prepare("
    SELECT COUNT(*) FROM trips t
    INNER JOIN users u ON t.driver_id = u.id
    WHERE u.referrer_id = ? AND t.status = 'approved'
");
$totalTripsFromReferred->execute([$userId]);
$totalTripsFromReferred = $totalTripsFromReferred->fetchColumn() ?: 0;
?>

<style>
    .referral-hero {
        background: linear-gradient(135deg, #8B0000 0%, #a52a2a 30%, #d97706 60%, #f59e0b 80%, #fef3c7 100%);
        border-radius: 20px;
        padding: 40px 30px;
        color: white;
        margin-bottom: 30px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        position: relative;
        overflow: hidden;
    }
    .referral-hero::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -50%;
        width: 200%;
        height: 200%;
        background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
        animation: rotate 20s linear infinite;
    }
    .referral-hero .content {
        position: relative;
        z-index: 1;
    }
</style>

<style>
    .referral-stat-card {
        background: white;
        border-radius: 15px;
        padding: 25px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        transition: all 0.3s ease;
        border: none;
        height: 100%;
        position: relative;
        overflow: hidden;
    }
    .referral-stat-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 4px;
        height: 100%;
        background: linear-gradient(180deg, #d97706, #8b1a1a);
    }
    .referral-stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 25px rgba(217, 119, 6, 0.2);
    }
    .referral-stat-icon {
        width: 60px;
        height: 60px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.8rem;
        margin-bottom: 15px;
    }
    .referral-stat-icon.primary { background: linear-gradient(135deg, #8B0000, #a52a2a); color: white; }
    .referral-stat-icon.success { background: linear-gradient(135deg, #10b981, #059669); color: white; }
    .referral-stat-icon.info { background: linear-gradient(135deg, #3b82f6, #2563eb); color: white; }
    .referral-stat-value {
        font-size: 2rem;
        font-weight: 700;
        color: #1e293b;
        margin: 10px 0;
        font-family: 'Poppins', sans-serif;
    }
    .referral-stat-label {
        color: #64748b;
        font-size: 0.95rem;
        font-weight: 500;
        margin: 0;
    }
</style>

<!-- Hero Section -->
<div class="referral-hero mb-4">
    <div class="content">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h2 class="mb-2" style="font-size: 2rem; font-weight: 700; text-shadow: 0 2px 10px rgba(0,0,0,0.3);">
                    <i class="bi bi-share-fill"></i> ड्राइवर जोड़ें और कमाई करें!
                </h2>
                <p class="mb-0" style="font-size: 1.1rem; opacity: 0.95;">
                    आपके ड्राइवर की हर सफर पर <strong>2% कमीशन</strong> मिलता है। अगर आपके रेफरल/ड्राइवर ने दूसरा ड्राइवर जोड़ा, तो उस ड्राइवर की हर सफर पर <strong>1% अतिरिक्त कमीशन</strong> मिलता है - जीवन भर!
                </p>
            </div>
            <div class="col-md-4 text-end">
                <div style="background: rgba(255,255,255,0.2); backdrop-filter: blur(10px); border-radius: 15px; padding: 20px; display: inline-block; min-width: 200px;">
                    <p class="mb-1" style="font-size: 0.9rem; opacity: 0.9; margin: 0;">कुल कमीशन</p>
                    <h2 class="mb-0" style="font-size: 2.5rem; font-weight: 700; text-shadow: 0 2px 10px rgba(0,0,0,0.3);">
                        <?php echo formatCurrency($totalCommission); ?>
                    </h2>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-4 col-sm-6">
        <div class="referral-stat-card">
            <div class="referral-stat-icon primary">
                <i class="bi bi-people-fill"></i>
            </div>
            <div class="referral-stat-value"><?php echo $totalReferred; ?></div>
            <p class="referral-stat-label">जुड़े ड्राइवर</p>
            <small class="text-muted d-block mt-1">कुल संख्या</small>
        </div>
    </div>
    <div class="col-md-4 col-sm-6">
        <div class="referral-stat-card">
            <div class="referral-stat-icon success">
                <i class="bi bi-wallet2-fill"></i>
            </div>
            <div class="referral-stat-value" style="font-size: 1.6rem;"><?php echo formatCurrency($totalCommission); ?></div>
            <p class="referral-stat-label">कुल कमीशन</p>
            <small class="text-muted d-block mt-1">सभी समय</small>
        </div>
    </div>
    <div class="col-md-4 col-sm-6">
        <div class="referral-stat-card">
            <div class="referral-stat-icon info">
                <i class="bi bi-calendar-month"></i>
            </div>
            <div class="referral-stat-value" style="font-size: 1.6rem;"><?php echo formatCurrency($thisMonthCommission); ?></div>
            <p class="referral-stat-label">इस महीने की कमाई</p>
            <small class="text-muted d-block mt-1">मौजूदा महीना</small>
        </div>
    </div>
</div>

<!-- Earnings Info Card -->
<div class="card mb-4" style="background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%); border-left: 4px solid #f59e0b;">
    <div class="card-body">
        <h5 class="mb-3" style="color: #92400e; font-weight: 600;">
            <i class="bi bi-lightbulb-fill"></i> कमाई कैसे होगी?
        </h5>
        <div class="row">
            <div class="col-md-6 mb-3">
                <div class="d-flex align-items-start">
                    <div class="me-3">
                        <div style="width: 40px; height: 40px; background: linear-gradient(135deg, #10b981, #059669); border-radius: 8px; display: flex; align-items: center; justify-content: center; color: white; font-weight: 600;">
                            2%
                        </div>
                    </div>
                    <div>
                        <strong style="color: #065f46;">प्रत्यक्ष रेफरल</strong>
                        <p class="mb-0" style="color: #047857; font-size: 0.9rem;">आपके ड्राइवर की हर सफर पर</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 mb-3">
                <div class="d-flex align-items-start">
                    <div class="me-3">
                        <div style="width: 40px; height: 40px; background: linear-gradient(135deg, #3b82f6, #2563eb); border-radius: 8px; display: flex; align-items: center; justify-content: center; color: white; font-weight: 600;">
                            1%
                        </div>
                    </div>
                    <div>
                        <strong style="color: #1e40af;">अप्रत्यक्ष रेफरल</strong>
                        <p class="mb-0" style="color: #1e3a8a; font-size: 0.9rem;">आपके रेफरल/ड्राइवर के जोड़े ड्राइवर की हर सफर पर</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        <div class="card">
            <div class="card-header" style="background: linear-gradient(135deg, #d97706, #f59e0b); color: white; border: none;">
                <h5 class="mb-0"><i class="bi bi-share-fill"></i> रेफरल लिंक शेयर करें</h5>
            </div>
            <div class="card-body">
                <p class="text-muted">इस लिंक को ड्राइवरों के साथ शेयर करें। जब वे आपके लिंक से रजिस्टर करेंगे, तो वे स्वचालित रूप से आपसे जुड़ जाएंगे।</p>
                
                <?php
                $referralLink = BASE_URL . 'register.php?ref=' . urlencode($_SESSION['username']);
                ?>
                
                <div class="mb-3">
                    <label class="form-label"><strong>आपका रेफरल लिंक:</strong></label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="referralLink" value="<?php echo htmlspecialchars($referralLink); ?>" readonly>
                        <button class="btn btn-primary" type="button" onclick="copyReferralLink()">
                            <i class="bi bi-clipboard"></i> कॉपी करें
                        </button>
                    </div>
                    <small class="text-muted">लिंक कॉपी करने के लिए कॉपी बटन पर क्लिक करें</small>
                </div>

                <div class="mb-3">
                    <label class="form-label"><strong>या इनके माध्यम से शेयर करें:</strong></label>
                    <div class="d-flex gap-2 flex-wrap">
                        <a href="https://wa.me/?text=<?php echo urlencode('मेरे रेफरल लिंक से ड्राइवर के रूप में जुड़ें: ' . $referralLink); ?>" 
                           target="_blank" class="btn btn-success btn-sm">
                            <i class="bi bi-whatsapp"></i> WhatsApp
                        </a>
                        <a href="mailto:?subject=ड्राइवर रेफरल&body=<?php echo urlencode('मेरे रेफरल लिंक से ड्राइवर के रूप में जुड़ें: ' . $referralLink); ?>" 
                           class="btn btn-primary btn-sm">
                            <i class="bi bi-envelope"></i> ईमेल
                        </a>
                        <button class="btn btn-secondary btn-sm" onclick="shareLink()">
                            <i class="bi bi-share"></i> शेयर करें
                        </button>
                    </div>
                </div>

                <div class="alert alert-info" data-no-auto-hide>
                    <i class="bi bi-info-circle"></i> <strong>यह कैसे काम करता है:</strong>
                    <ol class="mb-2 mt-2">
                        <li>अपना रेफरल लिंक ड्राइवर के साथ शेयर करें</li>
                        <li>ड्राइवर लिंक से रजिस्ट्रेशन करेगा</li>
                        <li>ड्राइवर अपने आप आपसे जुड़ जाएगा</li>
                        <li>आप उनके पूर्ण सफर पर <strong>2% कमीशन</strong> कमाते हैं</li>
                        <li>अगर आपके रेफरल/ड्राइवर ने दूसरा ड्राइवर जोड़ा, तो उस ड्राइवर की हर सफर पर <strong>1% अतिरिक्त कमीशन</strong> मिलता है</li>
                    </ol>
                    <p class="mb-0"><strong>जितने ज्यादा ड्राइवर, ➡️ उतने ज्यादा लाइफटाइम कमाई!</strong></p>
                </div>
            </div>
        </div>
    </div>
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
                                <th><i class="bi bi-calendar-plus"></i> जुड़े</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($referredDrivers)): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">
                                        <i class="bi bi-inbox" style="font-size: 2rem; opacity: 0.5;"></i><br>
                                        अभी तक कोई ड्राइवर नहीं जुड़ा
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($referredDrivers as $driver): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($driver['full_name']); ?></td>
                                        <td><?php echo $driver['completed_trips']; ?></td>
                                        <td><strong><?php echo formatCurrency($driver['commission_earned']); ?></strong></td>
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
        alert('रेफरल लिंक कॉपी हो गया!');
    } catch (err) {
        // Fallback for older browsers
        document.execCommand('copy');
        alert('रेफरल लिंक कॉपी हो गया!');
    }
}

function shareLink() {
    const link = document.getElementById('referralLink').value;
    if (navigator.share) {
        navigator.share({
            title: 'ड्राइवर रेफरल लिंक',
            text: 'मेरे रेफरल लिंक से ड्राइवर के रूप में जुड़ें',
            url: link
        }).catch(err => console.log('Error sharing', err));
    } else {
        copyReferralLink();
    }
}
</script>

<?php include 'includes/footer.php'; ?>

