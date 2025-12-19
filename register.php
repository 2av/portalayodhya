<?php
require_once 'config/config.php';

// If logged in, redirect to dashboard
if (isLoggedIn()) {
    header('Location: ' . BASE_URL . 'index.php');
    exit;
}

$error = '';
$success = '';

// Get referrer code from URL parameter
$refFromUrl = $_GET['ref'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $full_name = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $hasVehicle = !empty($_POST['has_vehicle']);
    $role = $hasVehicle ? 'driver' : 'referrer';
    $referrer_code = trim($_POST['referrer_code'] ?? '');
    
    // Vehicle details (if driver)
    $vehicle_type = trim($_POST['vehicle_type'] ?? '');
    $vehicle_model = trim($_POST['vehicle_model'] ?? '');
    $vehicle_number = trim($_POST['vehicle_number'] ?? '');
    $license_number = trim($_POST['license_number'] ?? '');
    
    // Location details (if driver)
    $latitude = !empty($_POST['latitude']) ? floatval($_POST['latitude']) : null;
    $longitude = !empty($_POST['longitude']) ? floatval($_POST['longitude']) : null;
    $address = trim($_POST['address'] ?? '');
    $preferred_radius = !empty($_POST['preferred_radius_km']) ? floatval($_POST['preferred_radius_km']) : 0;

    if ($username && $email && $password && $full_name) {
        $db = getDB();
        
        // Check if username exists
        $check = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $check->execute([$username, $email]);
        if ($check->fetch()) {
            $error = 'Username or email already exists';
        } else {
            // Validate referrer code if provided (from form or URL)
            $referrerId = null;
            $referrerCodeToUse = $referrer_code ?: $refFromUrl;
            
            if ($referrerCodeToUse) {
                $refCheck = $db->prepare("SELECT id, full_name FROM users WHERE username = ? AND id != ?");
                $refCheck->execute([$referrerCodeToUse, 0]);
                $referrer = $refCheck->fetch();
                if ($referrer) {
                    $referrerId = $referrer['id'];
                    $success = 'Registration successful! You have been referred by ' . htmlspecialchars($referrer['full_name']) . '. You can now login.';
                } else {
                    $error = 'Invalid referrer code';
                }
            }

            if (!$error) {
                try {
                    $db->beginTransaction();

                    // Create user (ensure is_active is set to 1)
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $db->prepare("
                        INSERT INTO users (username, email, password, full_name, phone, role, referrer_id, is_active)
                        VALUES (?, ?, ?, ?, ?, ?, ?, 1)
                    ");
                    $stmt->execute([$username, $email, $hashedPassword, $full_name, $phone, $role, $referrerId]);
                    $userId = $db->lastInsertId();

                    // If driver, add vehicle details and location
                    if ($role === 'driver') {
                        $driverStmt = $db->prepare("
                            INSERT INTO drivers (user_id, vehicle_type, vehicle_model, vehicle_number, license_number, latitude, longitude, address, location_updated_at, preferred_radius_km)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)
                        ");
                        $driverStmt->execute([
                            $userId, 
                            $vehicle_type, 
                            $vehicle_model, 
                            $vehicle_number, 
                            $license_number,
                            $latitude,
                            $longitude,
                            $address,
                            $preferred_radius
                        ]);
                    }

                    $db->commit();
                    if (!$success) {
                        $success = 'Registration successful! You can now login.';
                    }
                } catch (Exception $e) {
                    $db->rollBack();
                    $error = 'Registration failed: ' . $e->getMessage();
                }
            }
        }
    } else {
        $error = 'Please fill all required fields';
    }
}

$pageTitle = 'Register';
include 'includes/header.php';
?>

<style>
    .register-page {
        background: linear-gradient(135deg, #8b1a1a 0%, #a52a2a 30%, #d97706 60%, #f59e0b 80%, #fef3c7 100%);
        min-height: 100vh;
        padding: 40px 0;
        position: relative;
        overflow: hidden;
    }
    .register-page::before {
        content: '';
        position: absolute;
        width: 500px;
        height: 500px;
        background: rgba(255, 255, 255, 0.1);
        border-radius: 50%;
        top: -250px;
        right: -250px;
        animation: float 6s ease-in-out infinite;
    }
    .register-page::after {
        content: '';
        position: absolute;
        width: 400px;
        height: 400px;
        background: rgba(255, 255, 255, 0.08);
        border-radius: 50%;
        bottom: -200px;
        left: -200px;
        animation: float 8s ease-in-out infinite reverse;
    }
    @keyframes float {
        0%, 100% { transform: translateY(0px) rotate(0deg); }
        50% { transform: translateY(-20px) rotate(5deg); }
    }
    .register-card {
        background: rgba(255, 255, 255, 0.98);
        backdrop-filter: blur(10px);
        border: none;
        border-radius: 20px;
        box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        overflow: hidden;
        position: relative;
        z-index: 1;
        animation: slideUp 0.6s ease-out;
    }
    @keyframes slideUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    .register-header {
        background: linear-gradient(135deg, #d97706 0%, #f59e0b 50%, #fbbf24 100%);
        color: white;
        padding: 30px;
        text-align: center;
        position: relative;
    }
    .register-header::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, transparent, rgba(255,255,255,0.5), transparent);
    }
    .register-header h4 {
        font-size: 1.8rem;
        font-weight: 700;
        margin: 0;
        text-shadow: 0 2px 10px rgba(0,0,0,0.2);
    }
    .register-header .icon-wrapper {
        width: 80px;
        height: 80px;
        background: rgba(255, 255, 255, 0.2);
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 15px;
        font-size: 2.5rem;
        backdrop-filter: blur(10px);
        box-shadow: 0 8px 20px rgba(0,0,0,0.2);
    }
    .form-group-icon {
        position: relative;
    }
    .form-group-icon i {
        position: absolute;
        left: 15px;
        top: 50%;
        transform: translateY(-50%);
            color: #d97706;
        font-size: 1.1rem;
        z-index: 2;
    }
    .form-group-icon input,
    .form-group-icon select {
        padding-left: 45px !important;
    }
    .form-label {
        font-weight: 600;
        color: #334155;
        margin-bottom: 8px;
        font-size: 0.95rem;
    }
    .form-control {
        border: 2px solid #e2e8f0;
        border-radius: 10px;
        padding: 12px 15px;
        transition: all 0.3s ease;
        font-size: 0.95rem;
    }
    .form-control:focus {
            border-color: #d97706;
        box-shadow: 0 0 0 0.2rem rgba(217, 119, 6, 0.15);
        transform: translateY(-2px);
    }
    .account-type-card {
        background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
        border: 2px solid #e2e8f0;
        border-radius: 15px;
        padding: 20px;
        transition: all 0.3s ease;
        cursor: pointer;
        position: relative;
        overflow: hidden;
    }
    .account-type-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(217, 119, 6, 0.1), transparent);
        transition: left 0.5s;
    }
    .account-type-card:hover::before {
        left: 100%;
    }
    .account-type-card:hover {
            border-color: #d97706;
        transform: translateY(-3px);
        box-shadow: 0 8px 20px rgba(217, 119, 6, 0.2);
    }
    .account-type-card.active {
        background: linear-gradient(135deg, #d97706 0%, #f59e0b 50%, #fbbf24 100%);
            border-color: #d97706;
        color: white;
    }
    .account-type-card.active .form-check-label,
    .account-type-card.active small {
        color: white;
    }
    .form-check-input {
        width: 24px;
        height: 24px;
        cursor: pointer;
        border: 2px solid #cbd5e1;
    }
    .form-check-input:checked {
        background-color: #d97706;
        border-color: #d97706;
    }
    .form-check-label {
        font-size: 1.05rem;
        font-weight: 600;
        cursor: pointer;
        margin-left: 10px;
    }
    .benefit-box {
        background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
        border-left: 4px solid #3b82f6;
        border-radius: 12px;
        padding: 20px;
        margin-top: 0;
        animation: fadeIn 0.5s ease;
        box-shadow: 0 4px 12px rgba(59, 130, 246, 0.1);
        width: 100%;
        display: block;
    }
    .benefit-box.success {
        background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
        border-left-color: #10b981;
        box-shadow: 0 4px 12px rgba(16, 185, 129, 0.1);
    }
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(-10px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .benefit-box strong {
        color: #1e40af;
        font-size: 1rem;
    }
    .benefit-box.success strong {
        color: #065f46;
    }
    .btn-register {
        background: linear-gradient(135deg, #d97706 0%, #f59e0b 50%, #fbbf24 100%);
        border: none;
        border-radius: 12px;
        padding: 15px 30px;
        font-size: 1.1rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        box-shadow: 0 8px 20px rgba(217, 119, 6, 0.4);
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
    }
    .btn-register::before {
        content: '';
        position: absolute;
        top: 50%;
        left: 50%;
        width: 0;
        height: 0;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.3);
        transform: translate(-50%, -50%);
        transition: width 0.6s, height 0.6s;
    }
    .btn-register:hover::before {
        width: 300px;
        height: 300px;
    }
    .btn-register:hover {
        transform: translateY(-3px);
        box-shadow: 0 12px 30px rgba(217, 119, 6, 0.5);
    }
    .btn-register:active {
        transform: translateY(-1px);
    }
    .driver-fields-section {
        background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
        border-radius: 15px;
        padding: 25px;
        margin-top: 20px;
        border: 2px solid #fbbf24;
        animation: slideDown 0.5s ease;
    }
    @keyframes slideDown {
        from {
            opacity: 0;
            max-height: 0;
            transform: translateY(-20px);
        }
        to {
            opacity: 1;
            max-height: 1000px;
            transform: translateY(0);
        }
    }
    .section-title {
        color: #92400e;
        font-weight: 700;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .section-title i {
        font-size: 1.5rem;
    }
    .alert {
        border-radius: 12px;
        border: none;
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    }
    .login-link {
            color: #d97706;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.3s ease;
    }
    .login-link:hover {
            color: #8b1a1a;
        text-decoration: underline;
    }
</style>

<div class="register-page">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-9 col-lg-8 col-xl-7">
                <div class="register-card">
                    <div class="register-header">
                        <div class="icon-wrapper">
                            <i class="bi bi-person-plus-fill"></i>
                        </div>
                        <h4>Create Your Account</h4>
                        <p class="mb-0 mt-2" style="opacity: 0.9;">Join Ayodhya Kashi Yatra and start earning today!</p>
                    </div>
                    <div class="card-body p-4 p-md-5">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>

                        <form method="POST" id="registerForm">
                            <div class="row">
                                <div class="col-md-6 mb-4">
                                    <label for="full_name" class="form-label">
                                        <i class="bi bi-person"></i> Full Name <span class="text-danger">*</span>
                                    </label>
                                    <div class="form-group-icon">
                                        <i class="bi bi-person-fill"></i>
                                        <input type="text" class="form-control" id="full_name" name="full_name" required maxlength="100" placeholder="Enter your full name">
                                    </div>
                                </div>
                                <div class="col-md-6 mb-4">
                                    <label for="username" class="form-label">
                                        <i class="bi bi-at"></i> Username <span class="text-danger">*</span>
                                    </label>
                                    <div class="form-group-icon">
                                        <i class="bi bi-person-badge"></i>
                                        <input type="text" class="form-control" id="username" name="username" required maxlength="50" placeholder="Choose a username">
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-4">
                                    <label for="email" class="form-label">
                                        <i class="bi bi-envelope"></i> Email <span class="text-danger">*</span>
                                    </label>
                                    <div class="form-group-icon">
                                        <i class="bi bi-envelope-fill"></i>
                                        <input type="email" class="form-control" id="email" name="email" required maxlength="100" placeholder="your.email@example.com">
                                    </div>
                                </div>
                                <div class="col-md-6 mb-4">
                                    <label for="phone" class="form-label">
                                        <i class="bi bi-phone"></i> Phone
                                    </label>
                                    <div class="form-group-icon">
                                        <i class="bi bi-telephone-fill"></i>
                                        <input type="tel" class="form-control" id="phone" name="phone" maxlength="20" placeholder="+91 1234567890">
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-4">
                                    <label for="password" class="form-label">
                                        <i class="bi bi-lock"></i> Password <span class="text-danger">*</span>
                                    </label>
                                    <div class="form-group-icon">
                                        <i class="bi bi-shield-lock-fill"></i>
                                        <input type="password" class="form-control" id="password" name="password" required minlength="6" placeholder="Minimum 6 characters">
                                    </div>
                                </div>
                                <div class="col-md-6 mb-4">
                                    <label class="form-label d-block">
                                        <i class="bi bi-toggles"></i> Account Type <span class="text-danger">*</span>
                                    </label>
                                    <div class="account-type-card" id="accountTypeCard">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="has_vehicle" name="has_vehicle" value="1">
                                            <label class="form-check-label" for="has_vehicle">
                                                <i class="bi bi-car-front-fill"></i> Do you have your own car/vehicle?
                                            </label>
                                        </div>
                                        <small class="d-block mt-2" style="font-size: 0.85rem;">
                                            <i class="bi bi-info-circle"></i> Unchecked = Referrer (no vehicle needed) &nbsp;|&nbsp; Checked = Driver / Malik (you have your own vehicle)
                                        </small>
                                    </div>
                                </div>
                            </div>

                            <!-- Benefit Box - Full Width Row -->
                            <div class="row">
                                <div class="col-12 mb-4">
                                    <div id="roleBenefit" class="benefit-box" data-no-auto-hide>
                                        <strong><i class="bi bi-gift-fill"></i> Referrer benefit:</strong> You don't need a vehicle. Share your referral link, register drivers and earn <strong>2% commission</strong> on each of their completed trips.
                                    </div>
                                </div>
                            </div>

                            <?php if ($refFromUrl): ?>
                                <div class="alert alert-info mb-4">
                                    <i class="bi bi-link-45deg"></i> You are registering through a referral link from <strong><?php echo htmlspecialchars($refFromUrl); ?></strong>
                                </div>
                                <input type="hidden" name="referrer_code" value="<?php echo htmlspecialchars($refFromUrl); ?>">
                            <?php else: ?>
                                <div class="mb-4">
                                    <label for="referrer_code" class="form-label">
                                        <i class="bi bi-person-heart"></i> Referrer Code (Optional)
                                    </label>
                                    <div class="form-group-icon">
                                        <i class="bi bi-ticket-perforated"></i>
                                        <input type="text" class="form-control" id="referrer_code" name="referrer_code" 
                                               placeholder="Enter username of person who referred you" maxlength="50">
                                    </div>
                                    <small class="text-muted mt-1 d-block">
                                        <i class="bi bi-info-circle"></i> If someone referred you, enter their username
                                    </small>
                                </div>
                            <?php endif; ?>

                            <div id="driverFields" class="driver-fields-section" style="display: none;">
                                <h5 class="section-title">
                                    <i class="bi bi-car-front-fill"></i> Vehicle Information (For Drivers)
                                </h5>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="vehicle_type" class="form-label">
                                            <i class="bi bi-car-front"></i> Vehicle Type
                                        </label>
                                        <div class="form-group-icon">
                                            <i class="bi bi-truck"></i>
                                            <input type="text" class="form-control" id="vehicle_type" name="vehicle_type" 
                                                   placeholder="e.g., Car, Bike, Auto" maxlength="50">
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="vehicle_model" class="form-label">
                                            <i class="bi bi-gear"></i> Vehicle Model
                                        </label>
                                        <div class="form-group-icon">
                                            <i class="bi bi-speedometer2"></i>
                                            <input type="text" class="form-control" id="vehicle_model" name="vehicle_model" 
                                                   placeholder="e.g., Maruti Swift, Honda Activa" maxlength="100">
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="vehicle_number" class="form-label">
                                            <i class="bi bi-123"></i> Vehicle Number
                                        </label>
                                        <div class="form-group-icon">
                                            <i class="bi bi-hash"></i>
                                            <input type="text" class="form-control" id="vehicle_number" name="vehicle_number" 
                                                   placeholder="e.g., UP-42-AB-1234" maxlength="50">
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="license_number" class="form-label">
                                            <i class="bi bi-card-text"></i> License Number
                                        </label>
                                        <div class="form-group-icon">
                                            <i class="bi bi-file-earmark-text"></i>
                                            <input type="text" class="form-control" id="license_number" name="license_number" 
                                                   placeholder="Enter your license number" maxlength="50">
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Location Picker Section -->
                                <div class="row mt-3">
                                    <div class="col-12 mb-3">
                                        <label class="form-label">
                                            <i class="bi bi-geo-alt-fill"></i> Your Current Location <span class="text-danger">*</span>
                                        </label>
                                        <small class="text-muted d-block mb-2">
                                            <i class="bi bi-info-circle"></i> Select your location on the map. This helps us assign you trips near your area.
                                        </small>
                                        <div id="locationMap" style="width: 100%; height: 300px; border-radius: 10px; border: 2px solid #e2e8f0; display: none;"></div>
                                        <div class="mt-2">
                                            <button type="button" class="btn btn-outline-primary btn-sm" id="getCurrentLocationBtn" style="display: none;">
                                                <i class="bi bi-crosshair"></i> Use My Current Location
                                            </button>
                                            <button type="button" class="btn btn-outline-secondary btn-sm" id="searchLocationBtn" style="display: none;">
                                                <i class="bi bi-search"></i> Search Location
                                            </button>
                                        </div>
                                        <input type="text" class="form-control mt-2" id="address" name="address" 
                                               placeholder="Selected address will appear here" readonly style="display: none;">
                                        <input type="hidden" id="latitude" name="latitude">
                                        <input type="hidden" id="longitude" name="longitude">
                                        <small class="text-danger d-block mt-1" id="locationError" style="display: none;">
                                            Please select your location on the map
                                        </small>
                                    </div>
                                </div>
                                
                                <!-- Preferred Pickup Radius Section -->
                                <div class="row mt-3">
                                    <div class="col-12 mb-3">
                                        <label for="preferred_radius_km" class="form-label">
                                            <i class="bi bi-compass"></i> Preferred Pickup Radius (km)
                                        </label>
                                        <div class="input-group">
                                            <input type="number" class="form-control" id="preferred_radius_km" name="preferred_radius_km" 
                                                   min="0" step="0.5" value="0" placeholder="Enter radius in kilometers">
                                            <span class="input-group-text">km</span>
                                        </div>
                                        <small class="text-muted d-block mt-2">
                                            <i class="bi bi-info-circle"></i> 
                                            <strong>How it works:</strong> Enter the maximum distance (in km) from your location where you're willing to pick up trips. 
                                            <br>
                                            <strong>Enter 0</strong> = You can take trips from anywhere (no distance limit)
                                            <br>
                                            <strong>Example:</strong> Enter 5 = You'll only receive trip assignments within 5 km from your location
                                        </small>
                                    </div>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-register w-100 mt-4">
                                <i class="bi bi-person-check-fill"></i> Create Account
                            </button>
                        </form>

                        <div class="text-center mt-4">
                            <p class="mb-0">
                                Already have an account? 
                                <a href="<?php echo BASE_URL; ?>login.php" class="login-link">
                                    <i class="bi bi-box-arrow-in-right"></i> Login here
                                </a>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        const driverFields = document.getElementById('driverFields');
        const hasVehicleCheckbox = document.getElementById('has_vehicle');
        const roleBenefit = document.getElementById('roleBenefit');
        const accountTypeCard = document.getElementById('accountTypeCard');

        function updateUI() {
            const isDriver = !!(hasVehicleCheckbox && hasVehicleCheckbox.checked);

            // Update account type card styling
            if (accountTypeCard) {
                if (isDriver) {
                    accountTypeCard.classList.add('active');
                } else {
                    accountTypeCard.classList.remove('active');
                }
            }

            // Show / hide driver vehicle fields with animation
            if (driverFields) {
                if (isDriver) {
                    driverFields.style.display = 'block';
                    setTimeout(() => {
                        driverFields.style.opacity = '1';
                    }, 10);
                } else {
                    driverFields.style.opacity = '0';
                    setTimeout(() => {
                        driverFields.style.display = 'none';
                    }, 300);
                }
            }
            

            // Update benefit text
            if (!roleBenefit) return;

            if (isDriver) {
                roleBenefit.classList.remove('benefit-box');
                roleBenefit.classList.add('benefit-box', 'success');
                roleBenefit.innerHTML =
                    '<strong><i class="bi bi-trophy-fill"></i> Driver / Malik benefit:</strong> You have your own vehicle. You will get trip assignments, complete rides and earn ' +
                    '<strong>90% of the fare</strong> from trips, plus <strong>2% referral commission</strong> when you refer other drivers.';
            } else {
                roleBenefit.classList.remove('success');
                roleBenefit.classList.add('benefit-box');
                roleBenefit.innerHTML =
                    '<strong><i class="bi bi-gift-fill"></i> Referrer benefit:</strong> You don\'t need a vehicle. Share your referral link, register drivers and earn ' +
                    '<strong>2% commission</strong> on each of their completed trips.';
            }
        }

        if (hasVehicleCheckbox) {
            hasVehicleCheckbox.addEventListener('change', updateUI);
        }

        // Make the card clickable
        if (accountTypeCard) {
            accountTypeCard.addEventListener('click', function(e) {
                if (e.target !== hasVehicleCheckbox && e.target !== hasVehicleCheckbox.nextElementSibling) {
                    hasVehicleCheckbox.checked = !hasVehicleCheckbox.checked;
                    updateUI();
                }
            });
        }

        // Initialise on page load
        updateUI();
    })();
</script>

<!-- Leaflet.js (OpenStreetMap) - Free Alternative -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<link rel="stylesheet" href="https://unpkg.com/leaflet-control-geocoder@1.13.0/dist/Control.Geocoder.css" />
<script src="https://unpkg.com/leaflet-control-geocoder@1.13.0/dist/Control.Geocoder.js"></script>

<script>
let map, marker, geocoder;
let selectedLat = null, selectedLng = null;

function initLocationPicker() {
    const hasVehicleCheckbox = document.getElementById('has_vehicle');
    const locationMap = document.getElementById('locationMap');
    const getCurrentLocationBtn = document.getElementById('getCurrentLocationBtn');
    const searchLocationBtn = document.getElementById('searchLocationBtn');
    const addressInput = document.getElementById('address');
    const locationError = document.getElementById('locationError');
    
    if (!hasVehicleCheckbox) return;
    
    // Show/hide location picker based on checkbox
    function toggleLocationPicker() {
        const isDriver = hasVehicleCheckbox.checked;
        if (isDriver && typeof L !== 'undefined') {
            locationMap.style.display = 'block';
            getCurrentLocationBtn.style.display = 'inline-block';
            searchLocationBtn.style.display = 'inline-block';
            addressInput.style.display = 'block';
            
            if (!map) {
                // Initialize map centered on Ayodhya, India
                map = L.map(locationMap).setView([26.7923, 82.1997], 12);
                
                // Add OpenStreetMap tiles
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '© OpenStreetMap contributors',
                    maxZoom: 19
                }).addTo(map);
                
                // Initialize geocoder
                geocoder = L.Control.Geocoder.nominatim();
                
                // Add search control
                const searchControl = L.Control.geocoder({
                    geocoder: geocoder,
                    placeholder: 'Search location...',
                    errorMessage: 'Nothing found.',
                    position: 'topright',
                    defaultMarkGeocode: false
                }).on('markgeocode', function(e) {
                    const latlng = e.geocode.center;
                    map.setView(latlng, 15);
                    placeMarker(latlng);
                    addressInput.value = e.geocode.name;
                }).addTo(map);
                
                // Add click listener to map
                map.on('click', function(e) {
                    placeMarker(e.latlng);
                    updateAddressFromLatLng(e.latlng);
                });
            }
        } else {
            locationMap.style.display = 'none';
            getCurrentLocationBtn.style.display = 'none';
            searchLocationBtn.style.display = 'none';
            addressInput.style.display = 'none';
            if (map) {
                map.remove();
                map = null;
                marker = null;
            }
            selectedLat = null;
            selectedLng = null;
            document.getElementById('latitude').value = '';
            document.getElementById('longitude').value = '';
            addressInput.value = '';
        }
    }
    
    function placeMarker(latlng) {
        if (marker) {
            marker.setLatLng(latlng);
        } else {
            marker = L.marker(latlng, { draggable: true }).addTo(map);
            
            marker.on('dragend', function() {
                updateAddressFromLatLng(marker.getLatLng());
            });
        }
        
        map.setView(latlng, map.getZoom() > 15 ? map.getZoom() : 15);
        selectedLat = latlng.lat;
        selectedLng = latlng.lng;
        document.getElementById('latitude').value = selectedLat;
        document.getElementById('longitude').value = selectedLng;
        locationError.style.display = 'none';
    }
    
    function updateAddressFromLatLng(latlng) {
        // Use our proxy endpoint for reverse geocoding
        addressInput.value = 'Loading address...';
        fetch(`<?php echo BASE_URL; ?>api/geocode.php?action=reverse&lat=${latlng.lat}&lng=${latlng.lng}`)
            .then(response => response.json())
            .then(data => {
                if (data && data.display_name) {
                    addressInput.value = data.display_name;
                } else if (data.error) {
                    addressInput.value = `Location: ${latlng.lat.toFixed(6)}, ${latlng.lng.toFixed(6)}`;
                    console.error('Geocoding error:', data.error);
                } else {
                    addressInput.value = `Location: ${latlng.lat.toFixed(6)}, ${latlng.lng.toFixed(6)}`;
                }
            })
            .catch(error => {
                console.error('Geocoding error:', error);
                addressInput.value = `Location: ${latlng.lat.toFixed(6)}, ${latlng.lng.toFixed(6)}`;
            });
    }
    
    // Get current location button
    getCurrentLocationBtn.addEventListener('click', function() {
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                function(position) {
                    const latlng = L.latLng(position.coords.latitude, position.coords.longitude);
                    placeMarker(latlng);
                    updateAddressFromLatLng(latlng);
                },
                function(error) {
                    alert('Unable to get your location. Please select manually on the map.');
                }
            );
        } else {
            alert('Geolocation is not supported by your browser. Please select manually on the map.');
        }
    });
    
    // Search location button
    searchLocationBtn.addEventListener('click', function() {
        const searchQuery = prompt('Enter location to search:');
        if (searchQuery) {
            fetch(`<?php echo BASE_URL; ?>api/geocode.php?action=search&q=${encodeURIComponent(searchQuery)}`)
                .then(response => response.json())
                .then(data => {
                    if (data && !data.error && data.length > 0) {
                        const result = data[0];
                        const latlng = L.latLng(parseFloat(result.lat), parseFloat(result.lon));
                        map.setView(latlng, 15);
                        placeMarker(latlng);
                        addressInput.value = result.display_name;
                    } else {
                        alert('Location not found. Please try a different search term or select on the map.');
                    }
                })
                .catch(error => {
                    console.error('Search error:', error);
                    alert('Error searching location. Please try selecting on the map directly.');
                });
        }
    });
    
    // Form validation
    const registerForm = document.getElementById('registerForm');
    if (registerForm) {
        registerForm.addEventListener('submit', function(e) {
            const isDriver = hasVehicleCheckbox.checked;
            if (isDriver && (!selectedLat || !selectedLng)) {
                e.preventDefault();
                locationError.style.display = 'block';
                locationMap.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return false;
            }
        });
    }
    
    // Watch checkbox changes
    hasVehicleCheckbox.addEventListener('change', toggleLocationPicker);
    
    // Initialize when Leaflet is loaded
    if (typeof L !== 'undefined') {
        toggleLocationPicker();
    } else {
        // Wait for Leaflet to load
        window.addEventListener('load', function() {
            setTimeout(toggleLocationPicker, 100);
        });
    }
}

// Initialize when page loads
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initLocationPicker);
} else {
    initLocationPicker();
}
</script>

<?php include 'includes/footer.php'; ?>

