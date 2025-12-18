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
    $role = $_POST['role'] ?? 'referrer';
    $referrer_code = trim($_POST['referrer_code'] ?? '');
    
    // Vehicle details (if driver)
    $vehicle_type = trim($_POST['vehicle_type'] ?? '');
    $vehicle_model = trim($_POST['vehicle_model'] ?? '');
    $vehicle_number = trim($_POST['vehicle_number'] ?? '');
    $license_number = trim($_POST['license_number'] ?? '');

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

                    // If driver, add vehicle details
                    if ($role === 'driver' && ($vehicle_type || $vehicle_model || $vehicle_number)) {
                        $driverStmt = $db->prepare("
                            INSERT INTO drivers (user_id, vehicle_type, vehicle_model, vehicle_number, license_number)
                            VALUES (?, ?, ?, ?, ?)
                        ");
                        $driverStmt->execute([$userId, $vehicle_type, $vehicle_model, $vehicle_number, $license_number]);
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

<div class="row justify-content-center">
    <div class="col-md-8 col-lg-6">
        <div class="card">
            <div class="card-header">
                <h4 class="mb-0"><i class="bi bi-person-plus-fill"></i> Register New Account</h4>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>

                <form method="POST" id="registerForm">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="full_name" class="form-label">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="full_name" name="full_name" required maxlength="100">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="username" class="form-label">Username <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="username" name="username" required maxlength="50">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="email" name="email" required maxlength="100">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="phone" class="form-label">Phone</label>
                            <input type="tel" class="form-control" id="phone" name="phone" maxlength="20">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" id="password" name="password" required minlength="6">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="role" class="form-label">Register As <span class="text-danger">*</span></label>
                            <select class="form-select" id="role" name="role" required>
                                <option value="referrer">Referrer (Can refer drivers)</option>
                                <option value="driver">Driver (Can complete trips)</option>
                            </select>
                        </div>
                    </div>

                    <?php if ($refFromUrl): ?>
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i> You are registering through a referral link from <strong><?php echo htmlspecialchars($refFromUrl); ?></strong>
                        </div>
                        <input type="hidden" name="referrer_code" value="<?php echo htmlspecialchars($refFromUrl); ?>">
                    <?php else: ?>
                        <div class="mb-3">
                            <label for="referrer_code" class="form-label">Referrer Code (Optional)</label>
                            <input type="text" class="form-control" id="referrer_code" name="referrer_code" 
                                   placeholder="Enter username of person who referred you" maxlength="50">
                            <small class="text-muted">If someone referred you, enter their username</small>
                        </div>
                    <?php endif; ?>

                    <div id="driverFields" style="display: none;">
                        <hr>
                        <h5>Vehicle Information (For Drivers)</h5>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="vehicle_type" class="form-label">Vehicle Type</label>
                                <input type="text" class="form-control" id="vehicle_type" name="vehicle_type" 
                                       placeholder="e.g., Car, Bike, Auto" maxlength="50">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="vehicle_model" class="form-label">Vehicle Model</label>
                                <input type="text" class="form-control" id="vehicle_model" name="vehicle_model" maxlength="100">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="vehicle_number" class="form-label">Vehicle Number</label>
                                <input type="text" class="form-control" id="vehicle_number" name="vehicle_number" maxlength="50">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="license_number" class="form-label">License Number</label>
                                <input type="text" class="form-control" id="license_number" name="license_number" maxlength="50">
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-person-check"></i> Register
                    </button>
                </form>

                <div class="text-center mt-3">
                    <p>Already have an account? <a href="<?php echo BASE_URL; ?>login.php">Login here</a></p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.getElementById('role').addEventListener('change', function() {
        const driverFields = document.getElementById('driverFields');
        if (this.value === 'driver') {
            driverFields.style.display = 'block';
        } else {
            driverFields.style.display = 'none';
        }
    });
</script>

<?php include 'includes/footer.php'; ?>

