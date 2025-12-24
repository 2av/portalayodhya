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
    
    $approvedTrips = $db->prepare("SELECT COUNT(*) FROM trips WHERE driver_id = ? AND status = 'approved'");
    $approvedTrips->execute([$userId]);
    $approvedTrips = $approvedTrips->fetchColumn();
    
    $totalEarnings = $db->prepare("SELECT SUM(driver_payout) FROM trips WHERE driver_id = ? AND status = 'approved'");
    $totalEarnings->execute([$userId]);
    $totalEarnings = $totalEarnings->fetchColumn() ?: 0;
    
    $referralEarnings = $db->prepare("SELECT SUM(amount) FROM commissions WHERE recipient_id = ? AND commission_type = 'referral'");
    $referralEarnings->execute([$userId]);
    $referralEarnings = $referralEarnings->fetchColumn() ?: 0;
    
    $totalRevenue = $totalEarnings + $referralEarnings;
    
    // This month's earnings
    $thisMonthEarnings = $db->prepare("
        SELECT SUM(driver_payout) FROM trips 
        WHERE driver_id = ? AND status = 'approved' 
        AND MONTH(fare_approved_at) = MONTH(CURRENT_DATE()) 
        AND YEAR(fare_approved_at) = YEAR(CURRENT_DATE())
    ");
    $thisMonthEarnings->execute([$userId]);
    $thisMonthEarnings = $thisMonthEarnings->fetchColumn() ?: 0;
    
    // Recent trips (last 5)
    $recentTrips = $db->prepare("
        SELECT t.*, 
               (SELECT full_name FROM users WHERE id = t.assigned_by) as assigned_by_name
        FROM trips t
        WHERE t.driver_id = ?
        ORDER BY t.created_at DESC
        LIMIT 5
    ");
    $recentTrips->execute([$userId]);
    $recentTrips = $recentTrips->fetchAll();
    
    // Pending trips list
    $pendingTripsList = $db->prepare("
        SELECT t.*, 
               (SELECT full_name FROM users WHERE id = t.assigned_by) as assigned_by_name
        FROM trips t
        WHERE t.driver_id = ? AND t.status IN ('assigned', 'in_progress', 'completed')
        ORDER BY t.trip_date ASC, t.created_at ASC
        LIMIT 5
    ");
    $pendingTripsList->execute([$userId]);
    $pendingTripsList = $pendingTripsList->fetchAll();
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
    
    // This month's commissions
    $thisMonthCommissions = $db->prepare("
        SELECT SUM(amount) FROM commissions 
        WHERE recipient_id = ? AND commission_type = 'referral'
        AND MONTH(created_at) = MONTH(CURRENT_DATE()) 
        AND YEAR(created_at) = YEAR(CURRENT_DATE())
    ");
    $thisMonthCommissions->execute([$userId]);
    $thisMonthCommissions = $thisMonthCommissions->fetchColumn() ?: 0;
    
    // Recent commissions (last 5)
    $recentCommissions = $db->prepare("
        SELECT c.*, 
               t.pickup_location, t.destination, t.fare_amount,
               u.full_name as referred_driver_name
        FROM commissions c
        INNER JOIN trips t ON c.trip_id = t.id
        INNER JOIN users u ON t.driver_id = u.id
        WHERE c.recipient_id = ? AND c.commission_type = 'referral'
        ORDER BY c.created_at DESC
        LIMIT 5
    ");
    $recentCommissions->execute([$userId]);
    $recentCommissions = $recentCommissions->fetchAll();
}
?>

<?php if (!isDriver()): ?>
<div class="page-header">
    <h2><i class="bi bi-house-door-fill"></i> Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</h2>
    <p><?php echo ucfirst($role); ?> Dashboard</p>
</div>
<?php endif; ?>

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
<style>
    .driver-dashboard-hero {
        background: linear-gradient(135deg, #8B0000 0%, #a52a2a 30%, #d97706 60%, #f59e0b 80%, #fef3c7 100%);
        border-radius: 20px;
        padding: 40px 30px;
        color: white;
        margin-bottom: 30px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        position: relative;
        overflow: hidden;
    }
    .driver-dashboard-hero::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -50%;
        width: 200%;
        height: 200%;
        background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
        animation: rotate 20s linear infinite;
    }
    @keyframes rotate {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }
    .driver-dashboard-hero .content {
        position: relative;
        z-index: 1;
    }
    .stat-card {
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
    .stat-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 5px;
        height: 100%;
        background: linear-gradient(180deg, var(--primary-color), var(--secondary-color));
    }
    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.15);
    }
    .stat-card-icon {
        width: 60px;
        height: 60px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.8rem;
        margin-bottom: 15px;
    }
    .stat-card-icon.primary { background: linear-gradient(135deg, #8B0000, #a52a2a); color: white; }
    .stat-card-icon.success { background: linear-gradient(135deg, #10b981, #059669); color: white; }
    .stat-card-icon.warning { background: linear-gradient(135deg, #f59e0b, #d97706); color: white; }
    .stat-card-icon.info { background: linear-gradient(135deg, #3b82f6, #2563eb); color: white; }
    .stat-card-value {
        font-size: 2rem;
        font-weight: 700;
        color: #1e293b;
        margin: 10px 0;
        font-family: 'Poppins', sans-serif;
    }
    .stat-card-label {
        color: #64748b;
        font-size: 0.95rem;
        font-weight: 500;
        margin: 0;
    }
    .quick-action-card {
        background: white;
        border-radius: 15px;
        padding: 20px;
        text-align: center;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        transition: all 0.3s ease;
        border: 2px solid transparent;
        text-decoration: none;
        color: inherit;
        display: block;
        height: 100%;
    }
    .quick-action-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        border-color: var(--primary-color);
        text-decoration: none;
        color: inherit;
    }
    .quick-action-icon {
        width: 70px;
        height: 70px;
        border-radius: 15px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2rem;
        margin: 0 auto 15px;
        background: linear-gradient(135deg, #d97706, #f59e0b);
        color: white;
    }
    .recent-activity-card {
        background: white;
        border-radius: 15px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        overflow: hidden;
    }
    .activity-item {
        padding: 15px 20px;
        border-bottom: 1px solid #e2e8f0;
        transition: background 0.2s ease;
    }
    .activity-item:last-child {
        border-bottom: none;
    }
    .activity-item:hover {
        background: #f8fafc;
    }
    .pending-trip-badge {
        display: inline-block;
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 600;
    }
    .badge-assigned { background: #dbeafe; color: #1e40af; }
    .badge-in-progress { background: #fef3c7; color: #92400e; }
    .badge-completed { background: #d1fae5; color: #065f46; }
</style>

<!-- Hero Section -->
<div class="driver-dashboard-hero">
    <div class="content text-center">
        <h2 class="mb-3" style="font-size: 2.5rem; font-weight: 700; text-shadow: 0 2px 10px rgba(0,0,0,0.3);">
            <i class="bi bi-speedometer2"></i> नमस्ते, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!
        </h2>
        <p class="mb-4" style="font-size: 1.2rem; opacity: 0.95;">आपका ड्राइवर डैशबोर्ड</p>
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div style="background: rgba(255,255,255,0.15); backdrop-filter: blur(10px); border-radius: 15px; padding: 25px;">
                    <h3 class="mb-2" style="font-size: 1.5rem; font-weight: 600;">कुल कमाई</h3>
                    <h1 class="mb-0" style="font-size: 3.5rem; font-weight: 700; text-shadow: 0 2px 10px rgba(0,0,0,0.3);">
                        <?php echo formatCurrency($totalRevenue); ?>
                    </h1>
                    <p class="mt-2 mb-0" style="opacity: 0.9;">सभी सफर और रेफरल से कुल कमाई</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-md-3 mb-4">
        <div class="stat-card">
            <div class="stat-card-icon primary">
                <i class="bi bi-map-fill"></i>
            </div>
            <div class="stat-card-value"><?php echo $totalTrips; ?></div>
            <p class="stat-card-label">कुल सफर</p>
            <small class="text-muted">सभी समय</small>
        </div>
    </div>
    <div class="col-md-3 mb-4">
        <div class="stat-card">
            <div class="stat-card-icon warning">
                <i class="bi bi-clock-history"></i>
            </div>
            <div class="stat-card-value"><?php echo $pendingTrips; ?></div>
            <p class="stat-card-label">लंबित सफर</p>
            <small class="text-muted">पूरे करने बाकी</small>
        </div>
    </div>
    <div class="col-md-3 mb-4">
        <div class="stat-card">
            <div class="stat-card-icon success">
                <i class="bi bi-check-circle-fill"></i>
            </div>
            <div class="stat-card-value"><?php echo $approvedTrips; ?></div>
            <p class="stat-card-label">स्वीकृत सफर</p>
            <small class="text-muted">कमाई मिली</small>
        </div>
    </div>
    <div class="col-md-3 mb-4">
        <div class="stat-card">
            <div class="stat-card-icon info">
                <i class="bi bi-calendar-month"></i>
            </div>
            <div class="stat-card-value"><?php echo formatCurrency($thisMonthEarnings); ?></div>
            <p class="stat-card-label">इस महीने की कमाई</p>
            <small class="text-muted">मौजूदा महीना</small>
        </div>
    </div>
</div>

<!-- Earnings Breakdown -->
<div class="row mb-4">
    <div class="col-md-6 mb-4">
        <div class="stat-card">
            <div class="d-flex align-items-center mb-3">
                <div class="stat-card-icon success" style="width: 50px; height: 50px; font-size: 1.5rem; margin-right: 15px;">
                    <i class="bi bi-wallet2-fill"></i>
                </div>
                <div>
                    <h5 class="mb-0" style="color: #64748b; font-weight: 600;">सफर से कमाई</h5>
                    <p class="mb-0 text-muted" style="font-size: 0.85rem;">सभी सफर से मिली कमाई</p>
                </div>
            </div>
            <h2 class="mb-0" style="font-size: 2.5rem; font-weight: 700; color: #10b981;">
                <?php echo formatCurrency($totalEarnings); ?>
            </h2>
        </div>
    </div>
    <div class="col-md-6 mb-4">
        <div class="stat-card">
            <div class="d-flex align-items-center mb-3">
                <div class="stat-card-icon info" style="width: 50px; height: 50px; font-size: 1.5rem; margin-right: 15px;">
                    <i class="bi bi-person-plus-fill"></i>
                </div>
                <div>
                    <h5 class="mb-0" style="color: #64748b; font-weight: 600;">रेफरल से कमाई</h5>
                    <p class="mb-0 text-muted" style="font-size: 0.85rem;">दूसरे ड्राइवर जोड़ने से</p>
                </div>
            </div>
            <h2 class="mb-0" style="font-size: 2.5rem; font-weight: 700; color: #3b82f6;">
                <?php echo formatCurrency($referralEarnings); ?>
            </h2>
        </div>
    </div>
</div>

<!-- Pending Trips Section -->
<?php if (count($pendingTripsList) > 0): ?>
<div class="row mb-4">
    <div class="col-12">
        <div class="recent-activity-card">
            <div class="card-header" style="background: linear-gradient(135deg, #d97706, #f59e0b); color: white; border: none;">
                <h5 class="mb-0"><i class="bi bi-exclamation-circle-fill"></i> लंबित सफर - तुरंत कार्रवाई करें</h5>
            </div>
            <div class="card-body p-0">
                <?php foreach ($pendingTripsList as $trip): ?>
                <div class="activity-item">
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="flex-grow-1">
                            <h6 class="mb-1">
                                <i class="bi bi-geo-alt-fill text-primary"></i> 
                                <?php echo htmlspecialchars($trip['pickup_location']); ?> 
                                <i class="bi bi-arrow-right mx-2 text-muted"></i>
                                <?php echo htmlspecialchars($trip['destination']); ?>
                            </h6>
                            <small class="text-muted">
                                <i class="bi bi-calendar"></i> <?php echo date('d M Y', strtotime($trip['trip_date'])); ?>
                                <?php if ($trip['fare_amount']): ?>
                                    | <i class="bi bi-currency-rupee"></i> <?php echo formatCurrency($trip['fare_amount']); ?>
                                <?php endif; ?>
                            </small>
                        </div>
                        <div class="ms-3">
                            <span class="pending-trip-badge badge-<?php echo $trip['status'] === 'assigned' ? 'assigned' : ($trip['status'] === 'in_progress' ? 'in-progress' : 'completed'); ?>">
                                <?php 
                                $statusText = [
                                    'assigned' => 'नियुक्त',
                                    'in_progress' => 'चल रहा है',
                                    'completed' => 'पूर्ण'
                                ];
                                echo $statusText[$trip['status']] ?? $trip['status'];
                                ?>
                            </span>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php if (count($pendingTripsList) >= 5): ?>
                <div class="card-footer text-center" style="background: #f8fafc;">
                    <a href="<?php echo BASE_URL; ?>driver/trips.php" class="btn btn-primary btn-sm">
                        <i class="bi bi-arrow-right"></i> सभी सफर देखें
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Quick Actions -->
<div class="row mb-4">
    <div class="col-12">
        <h4 class="mb-3" style="font-weight: 600; color: #1e293b;">
            <i class="bi bi-lightning-charge-fill text-warning"></i> त्वरित कार्रवाई
        </h4>
    </div>
    <div class="col-md-4 mb-3">
        <a href="<?php echo BASE_URL; ?>driver/trips.php" class="quick-action-card">
            <div class="quick-action-icon">
                <i class="bi bi-map-fill"></i>
            </div>
            <h5 class="mb-2" style="font-weight: 600;">मेरे सफर</h5>
            <p class="text-muted mb-0" style="font-size: 0.9rem;">सभी सफर देखें और प्रबंधित करें</p>
        </a>
    </div>
    <div class="col-md-4 mb-3">
        <a href="<?php echo BASE_URL; ?>driver/earnings.php" class="quick-action-card">
            <div class="quick-action-icon" style="background: linear-gradient(135deg, #10b981, #059669);">
                <i class="bi bi-wallet2-fill"></i>
            </div>
            <h5 class="mb-2" style="font-weight: 600;">कमाई देखें</h5>
            <p class="text-muted mb-0" style="font-size: 0.9rem;">विस्तृत कमाई रिपोर्ट</p>
        </a>
    </div>
    <div class="col-md-4 mb-3">
        <a href="<?php echo BASE_URL; ?>referrals.php" class="quick-action-card">
            <div class="quick-action-icon" style="background: linear-gradient(135deg, #3b82f6, #2563eb);">
                <i class="bi bi-person-plus-fill"></i>
            </div>
            <h5 class="mb-2" style="font-weight: 600;">ड्राइवर जोड़ें</h5>
            <p class="text-muted mb-0" style="font-size: 0.9rem;">रेफरल लिंक शेयर करें</p>
        </a>
    </div>
</div>

<?php else: ?>
<!-- Referrer Dashboard -->
<style>
    .referrer-dashboard-hero {
        background: linear-gradient(135deg, #8B0000 0%, #a52a2a 25%, #d97706 50%, #f59e0b 75%, #fef3c7 100%);
        border-radius: 20px;
        padding: 30px;
        color: white;
        box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        position: relative;
        overflow: hidden;
    }
    .referrer-dashboard-hero::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -50%;
        width: 200%;
        height: 200%;
        background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
        animation: rotate 20s linear infinite;
    }
    .referrer-dashboard-hero .content {
        position: relative;
        z-index: 1;
    }
    .referrer-stat-card {
        background: white;
        border-radius: 15px;
        padding: 20px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        transition: all 0.3s ease;
        border: none;
        height: 100%;
        position: relative;
        overflow: hidden;
    }
    .referrer-stat-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 4px;
        height: 100%;
        background: linear-gradient(180deg, #d97706, #8b1a1a);
    }
    .referrer-stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 25px rgba(217, 119, 6, 0.2);
    }
    .referrer-stat-card-icon {
        width: 55px;
        height: 55px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        flex-shrink: 0;
    }
    .referrer-stat-card-icon.primary { background: linear-gradient(135deg, #8B0000, #a52a2a); color: white; }
    .referrer-stat-card-icon.success { background: linear-gradient(135deg, #10b981, #059669); color: white; }
    .referrer-stat-card-icon.warning { background: linear-gradient(135deg, #f59e0b, #d97706); color: white; }
    .referrer-stat-card-icon.info { background: linear-gradient(135deg, #3b82f6, #2563eb); color: white; }
    .referrer-stat-card-value {
        font-size: 1.8rem;
        font-weight: 700;
        color: #1e293b;
        line-height: 1.2;
        font-family: 'Poppins', sans-serif;
    }
    .referrer-stat-card-label {
        color: #64748b;
        font-size: 0.9rem;
        font-weight: 500;
        margin: 0;
        line-height: 1.3;
    }
</style>

<!-- Hero Section -->
<div class="referrer-dashboard-hero mb-4">
    <div class="content">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h2 class="mb-2" style="font-size: 2rem; font-weight: 700; text-shadow: 0 2px 10px rgba(0,0,0,0.3);">
                    <i class="bi bi-share-fill"></i> नमस्ते, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!
                </h2>
                <p class="mb-0" style="font-size: 1.1rem; opacity: 0.95;">आपका रेफरर डैशबोर्ड</p>
            </div>
            <div class="col-md-4 text-end">
                <div style="background: rgba(255,255,255,0.2); backdrop-filter: blur(10px); border-radius: 15px; padding: 20px; display: inline-block; min-width: 200px;">
                    <p class="mb-1" style="font-size: 0.9rem; opacity: 0.9; margin: 0;">कुल कमीशन</p>
                    <h2 class="mb-0" style="font-size: 2.5rem; font-weight: 700; text-shadow: 0 2px 10px rgba(0,0,0,0.3);">
                        <?php echo formatCurrency($totalCommissions); ?>
                    </h2>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3 col-sm-6">
        <div class="referrer-stat-card">
            <div class="d-flex align-items-center mb-3">
                <div class="referrer-stat-card-icon primary me-3">
                    <i class="bi bi-people-fill"></i>
                </div>
                <div class="flex-grow-1">
                    <div class="referrer-stat-card-value mb-1"><?php echo $referredDrivers; ?></div>
                    <p class="referrer-stat-card-label mb-0">जुड़े ड्राइवर</p>
                </div>
            </div>
            <small class="text-muted d-block">कुल संख्या</small>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="referrer-stat-card">
            <div class="d-flex align-items-center mb-3">
                <div class="referrer-stat-card-icon success me-3">
                    <i class="bi bi-check-circle-fill"></i>
                </div>
                <div class="flex-grow-1">
                    <div class="referrer-stat-card-value mb-1"><?php echo $totalTrips; ?></div>
                    <p class="referrer-stat-card-label mb-0">पूर्ण सफर</p>
                </div>
            </div>
            <small class="text-muted d-block">स्वीकृत सफर</small>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="referrer-stat-card">
            <div class="d-flex align-items-center mb-3">
                <div class="referrer-stat-card-icon info me-3">
                    <i class="bi bi-calendar-month"></i>
                </div>
                <div class="flex-grow-1">
                    <div class="referrer-stat-card-value mb-1" style="font-size: 1.5rem;"><?php echo formatCurrency($thisMonthCommissions); ?></div>
                    <p class="referrer-stat-card-label mb-0">इस महीने की कमाई</p>
                </div>
            </div>
            <small class="text-muted d-block">मौजूदा महीना</small>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="referrer-stat-card">
            <div class="d-flex align-items-center mb-3">
                <div class="referrer-stat-card-icon warning me-3">
                    <i class="bi bi-wallet2-fill"></i>
                </div>
                <div class="flex-grow-1">
                    <div class="referrer-stat-card-value mb-1" style="font-size: 1.5rem;"><?php echo formatCurrency($totalCommissions); ?></div>
                    <p class="referrer-stat-card-label mb-0">कुल कमीशन</p>
                </div>
            </div>
            <small class="text-muted d-block">सभी समय</small>
        </div>
    </div>
</div>

<!-- Recent Commissions -->
<?php if (count($recentCommissions) > 0): ?>
<div class="row mb-4">
    <div class="col-12">
        <div class="recent-activity-card">
            <div class="card-header" style="background: linear-gradient(135deg, #d97706, #f59e0b); color: white; border: none;">
                <h5 class="mb-0"><i class="bi bi-cash-coin"></i> हाल की कमीशन</h5>
            </div>
            <div class="card-body p-0">
                <?php foreach ($recentCommissions as $comm): ?>
                <div class="activity-item">
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="flex-grow-1">
                            <h6 class="mb-1">
                                <i class="bi bi-person-fill text-primary"></i> 
                                <?php echo htmlspecialchars($comm['referred_driver_name']); ?>
                            </h6>
                            <small class="text-muted">
                                <i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($comm['pickup_location']); ?> 
                                <i class="bi bi-arrow-right mx-1"></i>
                                <?php echo htmlspecialchars($comm['destination']); ?>
                            </small>
                            <br>
                            <small class="text-muted">
                                <i class="bi bi-calendar"></i> <?php echo date('d M Y', strtotime($comm['created_at'])); ?>
                                | <i class="bi bi-currency-rupee"></i> सफर: <?php echo formatCurrency($comm['fare_amount']); ?>
                            </small>
                        </div>
                        <div class="ms-3 text-end">
                            <div class="stat-card-value" style="font-size: 1.5rem; color: #10b981;">
                                <?php echo formatCurrency($comm['amount']); ?>
                            </div>
                            <small class="text-muted">कमीशन</small>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                <div class="card-footer text-center" style="background: #f8fafc;">
                    <a href="<?php echo BASE_URL; ?>referrer/commissions.php" class="btn btn-primary btn-sm">
                        <i class="bi bi-arrow-right"></i> सभी कमीशन देखें
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Quick Actions -->
<div class="row mb-4">
    <div class="col-12">
        <h4 class="mb-3" style="font-weight: 600; color: #1e293b;">
            <i class="bi bi-lightning-charge-fill text-warning"></i> त्वरित कार्रवाई
        </h4>
    </div>
    <div class="col-md-6 mb-3">
        <a href="<?php echo BASE_URL; ?>referrals.php" class="quick-action-card">
            <div class="quick-action-icon" style="background: linear-gradient(135deg, #3b82f6, #2563eb);">
                <i class="bi bi-person-plus-fill"></i>
            </div>
            <h5 class="mb-2" style="font-weight: 600;">ड्राइवर जोड़ें</h5>
            <p class="text-muted mb-0" style="font-size: 0.9rem;">अपना रेफरल लिंक शेयर करें और कमाई करें</p>
        </a>
    </div>
    <div class="col-md-6 mb-3">
        <a href="<?php echo BASE_URL; ?>referrer/commissions.php" class="quick-action-card">
            <div class="quick-action-icon" style="background: linear-gradient(135deg, #10b981, #059669);">
                <i class="bi bi-wallet2-fill"></i>
            </div>
            <h5 class="mb-2" style="font-weight: 600;">कमीशन देखें</h5>
            <p class="text-muted mb-0" style="font-size: 0.9rem;">विस्तृत कमीशन रिपोर्ट और इतिहास</p>
        </a>
    </div>
</div>

<!-- Motivational Message -->
<div class="card mb-4" style="background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%); border-left: 4px solid #3b82f6;">
    <div class="card-body">
        <h5 class="mb-2" style="color: #1e40af; font-weight: 600;">
            <i class="bi bi-lightbulb-fill"></i> कैसे कमाई करें?
        </h5>
        <p class="mb-2" style="color: #1e3a8a;">
            <strong>1.</strong> अपना रेफरल लिंक शेयर करें<br>
            <strong>2.</strong> ड्राइवर आपके लिंक से रजिस्टर करें<br>
            <strong>3.</strong> वे सफर पूरे करते हैं<br>
            <strong>4.</strong> आपको हर सफर पर <strong>2% कमीशन</strong> मिलता है (अगर आपके रेफरल/ड्राइवर ने दूसरा जोड़ा, तो <strong>1% अतिरिक्त</strong>)<br>
            <strong>5.</strong> कमाई जीवन भर जारी रहती है!
        </p>
    </div>
</div>
<?php endif; ?>

<?php if (isAdmin()): ?>
<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="row">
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
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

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
                        <li>If your referral/driver refers another driver, you earn <strong><?php echo SECOND_LEVEL_REFERRAL_COMMISSION_PERCENT; ?>% additional commission</strong> on every trip that second driver completes</li>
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

