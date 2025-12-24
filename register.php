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
    $password = $_POST['password'] ?? '';
    $full_name = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $hasVehicle = !empty($_POST['has_vehicle']);
    $role = $hasVehicle ? 'driver' : 'referrer';
    $referrer_code = trim($_POST['referrer_code'] ?? '');
    
    // Address fields from pincode API (for drivers only)
    $pincode = trim($_POST['pincode'] ?? '');
    $post_office_name = trim($_POST['post_office_name'] ?? '');
    $branch_type = trim($_POST['branch_type'] ?? '');
    $delivery_status = trim($_POST['delivery_status'] ?? '');
    $circle = trim($_POST['circle'] ?? '');
    $district = trim($_POST['district'] ?? '');
    $division = trim($_POST['division'] ?? '');
    $region = trim($_POST['region'] ?? '');
    $block = trim($_POST['block'] ?? '');
    $state = trim($_POST['state'] ?? '');
    $country = trim($_POST['country'] ?? 'India');
    
    // Validate mobile number format
    if ($phone) {
        // Remove spaces, hyphens, and other formatting characters
        $phoneClean = preg_replace('/[\s\-\(\)]/', '', $phone);
        
        // Only remove country code prefix if number has more than 10 digits
        // This prevents removing 91 from valid 10-digit numbers that start with 91
        if (strlen($phoneClean) > 10) {
            // Check if it starts with +91 or 91, remove it for validation
            if (preg_match('/^(\+91|91)/', $phoneClean)) {
                $phoneClean = preg_replace('/^(\+91|91)/', '', $phoneClean);
            }
        }
        
        // Check if it starts with 0, remove it (only if it makes it 10 digits)
        if (preg_match('/^0/', $phoneClean) && strlen($phoneClean) == 11) {
            $phoneClean = preg_replace('/^0/', '', $phoneClean);
        }
        
        // Validate: should be exactly 10 digits and only numbers
        if (!preg_match('/^\d{10}$/', $phoneClean)) {
            $error = 'गलत मोबाइल नंबर। कृपया सही 10 अंकों का मोबाइल नंबर डालें।';
        } else {
            // Store cleaned phone number (with +91 prefix for consistency)
            $phone = '+91' . $phoneClean;
        }
    }
    

    if ($password && $full_name && $phone) {
        $db = getDB();
        
        // Generate unique username from full_name
        function generateUsername($full_name, $db) {
            // Clean the name: remove spaces, special chars, convert to lowercase
            $base = preg_replace('/[^a-zA-Z0-9]/', '', strtolower($full_name));
            // Limit to 20 characters
            $base = substr($base, 0, 20);
            if (empty($base)) {
                $base = 'user';
            }
            
            $username = $base;
            $counter = 1;
            
            // Check if username exists, if yes, add number suffix
            while (true) {
                $check = $db->prepare("SELECT id FROM users WHERE username = ?");
                $check->execute([$username]);
                if (!$check->fetch()) {
                    break; // Username is unique
                }
                // Try with number suffix
                $suffix = $counter;
                $username = substr($base, 0, 20 - strlen((string)$suffix)) . $suffix;
                $counter++;
                if ($counter > 9999) {
                    // Fallback: use timestamp
                    $username = $base . time();
                    break;
                }
            }
            
            return $username;
        }
        
        // Generate username
        $username = generateUsername($full_name, $db);
        
        // Validate email if provided
        if ($email) {
            // Validate email format
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'गलत ईमेल पता। कृपया सही ईमेल डालें।';
            } else {
                // Check if email already exists
                $emailCheck = $db->prepare("SELECT id FROM users WHERE email = ?");
                $emailCheck->execute([$email]);
                if ($emailCheck->fetch()) {
                    $error = 'यह ईमेल पता पहले से रजिस्टर है। कृपया दूसरा ईमेल डालें या लॉगिन करें।';
                }
            }
        } else {
            // Email is optional, set to NULL if not provided
            $email = null;
        }
        
        // Check if mobile number already exists
        $phoneCheck = $db->prepare("SELECT id, full_name FROM users WHERE phone = ?");
        $phoneCheck->execute([$phone]);
        if ($phoneCheck->fetch()) {
            $error = 'यह मोबाइल नंबर पहले से रजिस्टर है। कृपया दूसरा नंबर डालें या लॉगिन करें।';
        }
        
        // Validate referrer code if provided (from form or URL) - only if phone is unique
            $referrerId = null;
        if (!$error) {
            $referrerCodeToUse = $referrer_code ?: $refFromUrl;
            
            if ($referrerCodeToUse) {
                $refCheck = $db->prepare("SELECT id, full_name FROM users WHERE username = ? AND id != ?");
                $refCheck->execute([$referrerCodeToUse, 0]);
                $referrer = $refCheck->fetch();
                if ($referrer) {
                    $referrerId = $referrer['id'];
                } else {
                    $error = 'गलत रेफरल कोड';
                }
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

                    // If driver, create driver record
                    if ($role === 'driver') {
                        $driverStmt = $db->prepare("
                            INSERT INTO drivers (user_id, vehicle_type, vehicle_model, vehicle_number, license_number, latitude, longitude, address, location_updated_at, preferred_radius_km)
                            VALUES (?, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0)
                        ");
                        $driverStmt->execute([$userId]);
                        
                        // Save address details if pincode is provided
                        if ($pincode && $post_office_name) {
                            $addressStmt = $db->prepare("
                                INSERT INTO user_addresses 
                                (user_id, pincode, post_office_name, branch_type, delivery_status, circle, district, division, region, block, state, country)
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                            ");
                            $addressStmt->execute([
                                $userId, $pincode, $post_office_name, $branch_type, $delivery_status,
                                $circle, $district, $division, $region, $block, $state, $country
                            ]);
                        }
                    }

                    $db->commit();
                    
                    // Auto-login user after successful registration
                    $_SESSION['user_id'] = $userId;
                    $_SESSION['username'] = $username;
                    $_SESSION['full_name'] = $full_name;
                    $_SESSION['role'] = $role;
                    $_SESSION['email'] = $email;
                    
                    // Redirect to dashboard automatically
                    header('Location: ' . BASE_URL . 'index.php');
                    exit;
                } catch (Exception $e) {
                    $db->rollBack();
                    $error = 'Registration failed: ' . $e->getMessage();
            }
        }
    } else {
        $error = 'कृपया सभी जरूरी जानकारी भरें (पूरा नाम, मोबाइल नंबर, और पासवर्ड)';
    }
}

// Get referrer's full name if referral link is present
$referrerFullName = '';
if ($refFromUrl) {
    try {
        $db = getDB();
        $refCheck = $db->prepare("SELECT full_name FROM users WHERE username = ? AND is_active = 1");
        $refCheck->execute([$refFromUrl]);
        $referrer = $refCheck->fetch();
        if ($referrer) {
            $referrerFullName = $referrer['full_name'];
        }
    } catch (Exception $e) {
        // If error, just continue without referrer name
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
        left: 8px;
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
    .form-group-icon.password-field {
        position: relative;
    }
    .form-group-icon.password-field input {
        padding-right: 45px !important;
    }
    .password-toggle {
        position: absolute;
        right: 15px;
        top: 50%;
        transform: translateY(-50%);
        background: none;
        border: none;
        color: #64748b;
        cursor: pointer;
        padding: 5px;
        z-index: 3;
        transition: color 0.3s ease;
    }
    .password-toggle:hover {
        color: #d97706;
    }
    .password-toggle:focus {
        outline: none;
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
        color: #334155;
    }
    .form-control::placeholder {
        color: #94a3b8;
        opacity: 0.7;
    }
    .form-control::-webkit-input-placeholder {
        color: #94a3b8;
        opacity: 0.7;
    }
    .form-control::-moz-placeholder {
        color: #94a3b8;
        opacity: 0.7;
    }
    .form-control:-ms-input-placeholder {
        color: #94a3b8;
        opacity: 0.7;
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
                        
                        <h4>रजिस्ट्रेशन</h4>
                        <p class="mb-0 mt-2" style="opacity: 0.9;">अयोध्या काशी यात्रा से जुड़ें और कमाई करना शुरू करें</p>
            </div>
                    <div class="card-body p-4 p-md-5">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>

                        <form method="POST" id="registerForm" autocomplete="off">
                            <div class="mb-4">
                                <label for="full_name" class="form-label">
                                    <i class="bi bi-person"></i> पूरा नाम <span class="text-danger">*</span>
                                </label>
                                <div class="form-group-icon">
                                    <i class="bi bi-person-fill"></i>
                                    <input type="text" class="form-control" id="full_name" name="full_name" required maxlength="100" placeholder="अपना पूरा नाम डालें" autocomplete="off">
                        </div>
                    </div>

                            <div class="mb-4">
                                <label for="phone" class="form-label">
                                    <i class="bi bi-phone"></i> मोबाइल नंबर <span class="text-danger">*</span>
                                </label>
                                <div class="form-group-icon">
                                    <i class="bi bi-telephone-fill"></i>
                                    <input type="tel" class="form-control" id="phone" name="phone" required maxlength="15" 
                                           pattern="[0-9+\s\-\(\)]{10,15}" 
                                           placeholder="10 अंकों का मोबाइल नंबर डालें" 
                                           title="10 अंकों का मोबाइल नंबर डालें (जैसे: 9876543210)"
                                           autocomplete="off">
                                </div>
                                <small class="text-muted d-block mt-1">
                                    <i class="bi bi-info-circle"></i> अपना 10 अंकों का मोबाइल नंबर डालें (जैसे: 9876543210)
                                </small>
                            </div>

                            <div class="mb-4">
                                <label for="email" class="form-label">
                                    <i class="bi bi-envelope"></i> ईमेल पता
                                </label>
                                <div class="form-group-icon">
                                    <i class="bi bi-envelope-fill"></i>
                                    <input type="email" class="form-control" id="email" name="email" maxlength="100" 
                                           placeholder="your.email@example.com" autocomplete="off">
                                </div>
                                <small class="text-muted d-block mt-1">
                                    <i class="bi bi-info-circle"></i> वैकल्पिक
                                </small>
                                <small class="text-danger d-none" id="emailError">
                                    <i class="bi bi-exclamation-circle"></i> कृपया सही ईमेल पता डालें
                                </small>
                        </div>

                            <div class="mb-4">
                                <label for="password" class="form-label">
                                    <i class="bi bi-lock"></i> पासवर्ड <span class="text-danger">*</span>
                                </label>
                                <div class="form-group-icon password-field">
                                    <i class="bi bi-shield-lock-fill"></i>
                                    <input type="password" class="form-control" id="password" name="password" required minlength="6" placeholder="कम से कम 6 अक्षर" autocomplete="new-password">
                                    <button type="button" class="password-toggle" id="togglePassword" aria-label="Show password">
                                        <i class="bi bi-eye" id="eyeIcon"></i>
                                    </button>
                        </div>
                    </div>

                            <div class="mb-4">
                                <label class="form-label d-block">
                                    <i class="bi bi-toggles"></i> अकाउंट का प्रकार <span class="text-danger">*</span>
                                </label>
                                <div class="account-type-card" id="accountTypeCard">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="has_vehicle" name="has_vehicle" value="1">
                                        <label class="form-check-label" for="has_vehicle">
                                            <i class="bi bi-car-front-fill"></i> क्या आपके पास अपनी गाड़ी है?
                                        </label>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Benefit Box - Full Width Row with sorted explanation -->
                            <div class="row">
                                <div class="col-12 mb-4">
                                    <div id="roleBenefit" class="benefit-box" data-no-auto-hide>
                                        <div id="benefitContent">
                                            <strong><i class="bi bi-gift-fill"></i> बिना गाड़ी वालों के लिए:</strong>
                                            <ul class="mb-2 mt-2" style="padding-left: 20px;">
                                                <li>आपको गाड़ी की जरूरत नहीं है</li>
                                                <li>अपना रेफरल लिंक शेयर करें</li>
                                                <li>ड्राइवर जोड़ें</li>
                                                <li>आपके ड्राइवर की हर सफर पर <strong>2% कमीशन</strong> कमाएं</li>
                                                <li>आपके रेफरल/ड्राइवर ने दूसरा ड्राइवर जोड़ा? <strong>1% अतिरिक्त कमीशन</strong> उस ड्राइवर की हर सफर पर</li>
                                                <li>कमाई जीवन भर जारी रहती है</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Driver Address Section (only shown when driver is selected) -->
                            <div id="driverAddressSection" style="display: none;">
                        <hr>
                                <h5 class="section-title">
                                    <i class="bi bi-geo-alt-fill"></i> पता की जानकारी
                                </h5>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                        <label class="form-label">पिनकोड</label>
                                        <div class="form-group-icon">
                                            <i class="bi bi-pin-map-fill"></i>
                                            <input type="text" class="form-control" id="pincode" name="pincode" maxlength="10" pattern="[0-9]{6}" placeholder="6 अंकों का पिनकोड डालें">
                                        </div>
                                        <small class="text-muted">पिनकोड डालने पर पता विवरण मिलेगा</small>
                                        <div id="pincodeLoading" class="spinner-border spinner-border-sm d-none" role="status" style="margin-left: 10px;">
                                            <span class="visually-hidden">Loading...</span>
                                        </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                        <label class="form-label">पोस्ट ऑफिस / क्षेत्र</label>
                                        <select class="form-select" id="postOfficeSelect" name="post_office_name" disabled>
                                            <option value="">पहले पिनकोड डालें</option>
                                        </select>
                                        <small class="text-muted" id="postOfficeHelp">पिनकोड डालने पर विकल्प दिखेंगे</small>
                            </div>
                        </div>
                                
                                <!-- Hidden fields to store address details -->
                                <input type="hidden" id="branch_type" name="branch_type">
                                <input type="hidden" id="delivery_status" name="delivery_status">
                                <input type="hidden" id="circle" name="circle">
                                <input type="hidden" id="district" name="district">
                                <input type="hidden" id="division" name="division">
                                <input type="hidden" id="region" name="region">
                                <input type="hidden" id="block" name="block">
                                <input type="hidden" id="state" name="state">
                                <input type="hidden" id="country" name="country" value="India">
                                
                                <!-- Display selected address details -->
                                <div id="addressDetails" class="alert alert-info mt-3" style="display: none;">
                                    <h6 class="mb-2"><i class="bi bi-info-circle"></i> चुना गया पता विवरण:</h6>
                        <div class="row">
                                        <div class="col-md-6">
                                            <small><strong>जिला:</strong> <span id="displayDistrict">-</span></small><br>
                                            <small><strong>राज्य:</strong> <span id="displayState">-</span></small><br>
                                            <small><strong>डिवीजन:</strong> <span id="displayDivision">-</span></small>
                                        </div>
                                        <div class="col-md-6">
                                            <small><strong>ब्लॉक:</strong> <span id="displayBlock">-</span></small><br>
                                            <small><strong>क्षेत्र:</strong> <span id="displayRegion">-</span></small><br>
                                            <small><strong>सर्कल:</strong> <span id="displayCircle">-</span></small>
                            </div>
                            </div>
                        </div>
                    </div>

                            <?php if ($refFromUrl && $referrerFullName): ?>
                                <div class="alert alert-info mb-4" data-no-auto-hide>
                                    <i class="bi bi-link-45deg"></i> आप <strong><?php echo htmlspecialchars($referrerFullName); ?></strong> के रेफरल लिंक से रजिस्टर हो रहे हैं
                                </div>
                                <input type="hidden" name="referrer_code" value="<?php echo htmlspecialchars($refFromUrl); ?>">
                            <?php endif; ?>

                            <button type="submit" class="btn btn-register w-100 mt-4">
                                <i class="bi bi-person-check-fill"></i> अकाउंट बनाएं
                    </button>
                </form>

                        <?php if (!$refFromUrl): ?>
                        <div class="text-center mt-4">
                            <p class="mb-0">
                                पहले से अकाउंट है? 
                                <a href="<?php echo BASE_URL; ?>login.php" class="login-link">
                                    <i class="bi bi-box-arrow-in-right"></i> यहाँ लॉगिन करें
                                </a>
                            </p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        const hasVehicleCheckbox = document.getElementById('has_vehicle');
        const roleBenefit = document.getElementById('roleBenefit');
        const accountTypeCard = document.getElementById('accountTypeCard');

        function updateUI() {
            const isDriver = !!(hasVehicleCheckbox && hasVehicleCheckbox.checked);
            const driverAddressSection = document.getElementById('driverAddressSection');

            // Show/hide driver address section
            if (driverAddressSection) {
                driverAddressSection.style.display = isDriver ? 'block' : 'none';
            }

            // Update account type card styling
            if (accountTypeCard) {
                if (isDriver) {
                    accountTypeCard.classList.add('active');
                } else {
                    accountTypeCard.classList.remove('active');
                }
            }

            // Update benefit text
            if (!roleBenefit) return;

            const benefitContent = document.getElementById('benefitContent');
            if (!benefitContent) return;
            
            if (isDriver) {
                roleBenefit.classList.remove('benefit-box');
                roleBenefit.classList.add('benefit-box', 'success');
                benefitContent.innerHTML =
                    '<strong><i class="bi bi-trophy-fill"></i> गाड़ी वालों के लिए:</strong>' +
                    '<ul class="mb-2 mt-2" style="padding-left: 20px;">' +
                    '<li>आपके पास अपनी गाड़ी है</li>' +
                    '<li>आपको सफर मिलेंगे</li>' +
                    '<li>सफर पूरे करें और हर सफर से <strong>90% कमाई</strong> करें</li>' +
                    '<li>साथ ही दूसरे ड्राइवर जोड़ने पर <strong>2% कमीशन</strong> भी मिलेगा</li>' +
                    '<li>दोनों तरह से कमाई करें - सफर और रेफरल</li>' +
                    '</ul>';
            } else {
                roleBenefit.classList.remove('success');
                roleBenefit.classList.add('benefit-box');
                benefitContent.innerHTML =
                    '<strong><i class="bi bi-gift-fill"></i> बिना गाड़ी वालों के लिए:</strong>' +
                    '<ul class="mb-2 mt-2" style="padding-left: 20px;">' +
                    '<li>आपको गाड़ी की जरूरत नहीं है</li>' +
                    '<li>अपना रेफरल लिंक शेयर करें</li>' +
                    '<li>ड्राइवर जोड़ें</li>' +
                    '<li>आपके ड्राइवर की हर सफर पर <strong>2% कमीशन</strong> कमाएं</li>' +
                    '<li>आपके रेफरल/ड्राइवर ने दूसरा ड्राइवर जोड़ा? <strong>1% अतिरिक्त कमीशन</strong> उस ड्राइवर की हर सफर पर</li>' +
                    '<li>कमाई जीवन भर जारी रहती है</li>' +
                    '</ul>';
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
    
    // Email validation
    (function() {
        const emailInput = document.getElementById('email');
        const emailError = document.getElementById('emailError');
        const registerForm = document.getElementById('registerForm');
        
        if (!emailInput || !emailError) return;
        
        function validateEmail(email) {
            // Email regex pattern
            const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return emailPattern.test(email);
        }
        
        function showEmailError() {
            emailError.classList.remove('d-none');
            emailInput.classList.add('is-invalid');
        }
        
        function hideEmailError() {
            emailError.classList.add('d-none');
            emailInput.classList.remove('is-invalid');
        }
        
        // Real-time validation on input (only if email is provided)
        emailInput.addEventListener('input', function() {
            const email = this.value.trim();
            if (email.length > 0) {
                if (validateEmail(email)) {
                    hideEmailError();
                } else {
                    showEmailError();
                }
            } else {
                // Email is optional, so hide error if empty
                hideEmailError();
            }
        });
        
        // Validation on blur
        emailInput.addEventListener('blur', function() {
            const email = this.value.trim();
            if (email.length > 0 && !validateEmail(email)) {
                showEmailError();
            } else {
                hideEmailError();
            }
        });
        
        // Form submission validation
        if (registerForm) {
            registerForm.addEventListener('submit', function(e) {
                const email = emailInput.value.trim();
                // Only validate if email is provided (it's optional)
                if (email && !validateEmail(email)) {
                    e.preventDefault();
                    showEmailError();
                    emailInput.focus();
                    emailInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    return false;
                }
            });
        }
    })();
    
    // Password visibility toggle
    (function() {
        const passwordInput = document.getElementById('password');
        const toggleButton = document.getElementById('togglePassword');
        const eyeIcon = document.getElementById('eyeIcon');
        
        if (passwordInput && toggleButton && eyeIcon) {
            toggleButton.addEventListener('click', function() {
                if (passwordInput.type === 'password') {
                    passwordInput.type = 'text';
                    eyeIcon.classList.remove('bi-eye');
                    eyeIcon.classList.add('bi-eye-slash');
                } else {
                    passwordInput.type = 'password';
                    eyeIcon.classList.remove('bi-eye-slash');
                    eyeIcon.classList.add('bi-eye');
                }
            });
        }
    })();
    
    // Pincode API integration
    (function() {
        const pincodeInput = document.getElementById('pincode');
        const postOfficeSelect = document.getElementById('postOfficeSelect');
        const pincodeLoading = document.getElementById('pincodeLoading');
        const postOfficeHelp = document.getElementById('postOfficeHelp');
        const addressDetails = document.getElementById('addressDetails');
        
        if (!pincodeInput || !postOfficeSelect) return;
        
        let pincodeData = [];
        
        pincodeInput.addEventListener('input', function() {
            const pincode = this.value.trim();
            
            // Reset fields
            postOfficeSelect.innerHTML = '<option value="">पहले पिनकोड डालें</option>';
            postOfficeSelect.disabled = true;
            addressDetails.style.display = 'none';
            clearHiddenFields();
            
            if (pincode.length === 6 && /^\d{6}$/.test(pincode)) {
                fetchPincodeData(pincode);
            } else if (pincode.length > 0) {
                postOfficeHelp.textContent = 'कृपया सही 6 अंकों का पिनकोड डालें';
                postOfficeHelp.className = 'text-muted text-danger';
            } else {
                postOfficeHelp.textContent = 'पिनकोड डालने पर विकल्प दिखेंगे';
                postOfficeHelp.className = 'text-muted';
            }
        });
        
        function fetchPincodeData(pincode) {
            pincodeLoading.classList.remove('d-none');
            postOfficeHelp.textContent = 'पता विवरण लोड हो रहा है...';
            postOfficeHelp.className = 'text-muted text-info';
            
            fetch(`https://api.postalpincode.in/pincode/${pincode}`)
                .then(response => response.json())
                .then(data => {
                    pincodeLoading.classList.add('d-none');
                    
                    if (data && data[0] && data[0].Status === 'Success' && data[0].PostOffice && data[0].PostOffice.length > 0) {
                        pincodeData = data[0].PostOffice;
                        populatePostOfficeDropdown(pincodeData);
                        postOfficeHelp.textContent = `${pincodeData.length} स्थान मिले`;
                        postOfficeHelp.className = 'text-muted text-success';
        } else {
                        postOfficeHelp.textContent = 'इस पिनकोड के लिए कोई पता नहीं मिला';
                        postOfficeHelp.className = 'text-muted text-danger';
                        postOfficeSelect.innerHTML = '<option value="">कोई पता नहीं मिला</option>';
                    }
                })
                .catch(error => {
                    pincodeLoading.classList.add('d-none');
                    postOfficeHelp.textContent = 'पता लाने में त्रुटि। कृपया पुनः प्रयास करें।';
                    postOfficeHelp.className = 'text-muted text-danger';
                    console.error('Error:', error);
                });
        }
        
        function populatePostOfficeDropdown(offices) {
            postOfficeSelect.innerHTML = '<option value="">पोस्ट ऑफिस / क्षेत्र चुनें</option>';
            
            offices.forEach((office, index) => {
                const option = document.createElement('option');
                option.value = office.Name;
                option.textContent = office.Name;
                option.dataset.index = index;
                postOfficeSelect.appendChild(option);
            });
            
            postOfficeSelect.disabled = false;
        }
        
        postOfficeSelect.addEventListener('change', function() {
            const selectedIndex = this.options[this.selectedIndex]?.dataset.index;
            
            if (selectedIndex !== undefined && pincodeData[selectedIndex]) {
                const office = pincodeData[selectedIndex];
                updateHiddenFields(office);
                displayAddressDetails(office);
            } else {
                clearHiddenFields();
                addressDetails.style.display = 'none';
            }
        });
        
        function updateHiddenFields(office) {
            document.getElementById('branch_type').value = office.BranchType || '';
            document.getElementById('delivery_status').value = office.DeliveryStatus || '';
            document.getElementById('circle').value = office.Circle || '';
            document.getElementById('district').value = office.District || '';
            document.getElementById('division').value = office.Division || '';
            document.getElementById('region').value = office.Region || '';
            document.getElementById('block').value = office.Block || '';
            document.getElementById('state').value = office.State || '';
            document.getElementById('country').value = office.Country || 'India';
        }
        
        function displayAddressDetails(office) {
            document.getElementById('displayDistrict').textContent = office.District || '-';
            document.getElementById('displayState').textContent = office.State || '-';
            document.getElementById('displayDivision').textContent = office.Division || '-';
            document.getElementById('displayBlock').textContent = office.Block || '-';
            document.getElementById('displayRegion').textContent = office.Region || '-';
            document.getElementById('displayCircle').textContent = office.Circle || '-';
            addressDetails.style.display = 'block';
        }
        
        function clearHiddenFields() {
            document.getElementById('branch_type').value = '';
            document.getElementById('delivery_status').value = '';
            document.getElementById('circle').value = '';
            document.getElementById('district').value = '';
            document.getElementById('division').value = '';
            document.getElementById('region').value = '';
            document.getElementById('block').value = '';
            document.getElementById('state').value = '';
        }
    })();
</script>


<?php include 'includes/footer.php'; ?>

